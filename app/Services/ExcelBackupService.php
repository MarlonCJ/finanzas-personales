<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\TransactionType;
use App\Models\Transaction;
use App\Models\User;
use App\Support\Money;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ExcelBackupService
{
    private const MONEY_FORMAT = '$ #,##0.00';

    public function __construct(
        private readonly DashboardService $dashboardService,
        private readonly BudgetService $budgetService
    ) {}

    /**
     * Genera un archivo Excel (.xlsx) organizado en 4 hojas y retorna contenido binario y metadatos.
     *
     * @return array{
     *     fileName: string,
     *     binary: string,
     *     sizeBytes: int,
     *     transactionsCount: int
     * }
     */
    public function generateBackup(User $user, ?string $dateFrom = null, ?string $dateTo = null): array
    {
        $filters = array_filter([
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
        ], static fn (?string $v): bool => $v !== null && $v !== '');

        $transactions = $this->dashboardService
            ->filteredTransactionsQuery($user, $filters)
            ->get();

        $accounts = $user->accounts()->orderByDesc('is_active')->orderBy('name')->get();
        $budgetSummary = $this->budgetService->getMonthlyProgress($user, (int) now()->year, (int) now()->month);
        $goals = $user->savingsGoals()->with('account')->orderBy('name')->get();

        $spreadsheet = new Spreadsheet;
        $spreadsheet->getProperties()
            ->setCreator((string) config('app.name', 'Finanzas Personales'))
            ->setTitle('Backup Finanzas Personales')
            ->setDescription('Respaldo estructurado de movimientos, cuentas, presupuestos y metas.');

        // Hoja 1: Resumen
        $summarySheet = $spreadsheet->getActiveSheet();
        $summarySheet->setTitle('Resumen');
        $this->buildSummarySheet($summarySheet, $user, $transactions, $accounts, $dateFrom, $dateTo);

        // Hoja 2: Movimientos
        $txSheet = $spreadsheet->createSheet();
        $txSheet->setTitle('Movimientos');
        $this->buildTransactionsSheet($txSheet, $transactions);

        // Hoja 3: Cuentas
        $accSheet = $spreadsheet->createSheet();
        $accSheet->setTitle('Cuentas');
        $this->buildAccountsSheet($accSheet, $accounts);

        // Hoja 4: Presupuestos y Metas
        $planSheet = $spreadsheet->createSheet();
        $planSheet->setTitle('Presupuestos y Metas');
        $this->buildPlanningSheet($planSheet, $budgetSummary, $goals);

        $spreadsheet->setActiveSheetIndex(0);

        $tempFile = tempnam(sys_get_temp_dir(), 'finanzas_xlsx_');
        if ($tempFile === false) {
            throw new \RuntimeException('No se pudo crear el archivo temporal para el backup Excel.');
        }

        try {
            $writer = new Xlsx($spreadsheet);
            $writer->save($tempFile);
            $binary = file_get_contents($tempFile);
            if ($binary === false) {
                throw new \RuntimeException('No se pudo leer el archivo Excel generado.');
            }
        } finally {
            @unlink($tempFile);
        }

        $periodTag = ($dateFrom || $dateTo)
            ? '_'.($dateFrom ?? 'inicio').'_a_'.($dateTo ?? 'hoy')
            : '';
        $fileName = 'Backup_Finanzas'.$periodTag.'_'.now()->format('Y-m-d_His').'.xlsx';

        return [
            'fileName' => $fileName,
            'binary' => $binary,
            'sizeBytes' => strlen($binary),
            'transactionsCount' => $transactions->count(),
        ];
    }

    /**
     * @param  \Illuminate\Support\Collection<int, Transaction>  $transactions
     * @param  \Illuminate\Support\Collection<int, \App\Models\Account>  $accounts
     */
    private function buildSummarySheet(
        Worksheet $sheet,
        User $user,
        $transactions,
        $accounts,
        ?string $dateFrom,
        ?string $dateTo
    ): void {
        $sheet->setCellValue('A1', 'BACKUP DE FINANZAS PERSONALES');
        $sheet->mergeCells('A1:D1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(15)->getColor()->setARGB('FF0F172A');

        $sheet->setCellValue('A2', 'Usuario:');
        $sheet->setCellValueExplicit('B2', TransactionCsvService::sanitizeCell($user->name), DataType::TYPE_STRING);
        $sheet->setCellValue('A3', 'Generado:');
        $sheet->setCellValue('B3', now()->format('Y-m-d H:i:s'));
        $sheet->setCellValue('A4', 'Periodo:');
        $sheet->setCellValue('B4', ($dateFrom || $dateTo) ? (($dateFrom ?? 'Inicio').' hasta '.($dateTo ?? 'Hoy')) : 'Historial completo');

        $totalBalanceCents = 0;
        foreach ($accounts->where('is_active', true) as $acc) {
            $totalBalanceCents += Money::toCents((string) $acc->current_balance);
        }

        $incomeCents = 0;
        $expenseCents = 0;
        $byCategory = [];

        foreach ($transactions as $tx) {
            $cents = Money::toCents((string) $tx->amount);
            if ($tx->type === TransactionType::Income) {
                $incomeCents += $cents;
            } elseif ($tx->type === TransactionType::Expense) {
                $expenseCents += $cents;
                $catName = $tx->category?->full_name ?? 'Sin categoría';
                $byCategory[$catName] = ($byCategory[$catName] ?? 0) + $cents;
            }
        }
        arsort($byCategory);

        $sheet->setCellValue('A6', 'Indicador');
        $sheet->setCellValue('B6', 'Valor');
        $this->styleHeaderRow($sheet, 'A6:B6');

        $kpis = [
            ['Saldo consolidado (cuentas activas)', (float) Money::fromCents($totalBalanceCents)],
            ['Total ingresos en el backup', (float) Money::fromCents($incomeCents)],
            ['Total gastos en el backup', (float) Money::fromCents($expenseCents)],
            ['Balance neto (ingresos - gastos)', (float) Money::fromCents($incomeCents - $expenseCents)],
            ['Cantidad de movimientos exportados', $transactions->count()],
        ];

        $row = 7;
        foreach ($kpis as $idx => [$label, $value]) {
            $sheet->setCellValue("A{$row}", $label);
            $sheet->setCellValue("B{$row}", $value);
            if ($idx < 4) {
                $sheet->getStyle("B{$row}")->getNumberFormat()->setFormatCode(self::MONEY_FORMAT);
            }
            $row++;
        }

        // Gastos por categoría
        $catStart = $row + 2;
        $sheet->setCellValue("A{$catStart}", 'Gastos por categoría');
        $sheet->setCellValue("B{$catStart}", 'Total');
        $this->styleHeaderRow($sheet, "A{$catStart}:B{$catStart}");

        $r = $catStart + 1;
        foreach ($byCategory as $catName => $cents) {
            $sheet->setCellValueExplicit("A{$r}", TransactionCsvService::sanitizeCell($catName), DataType::TYPE_STRING);
            $sheet->setCellValue("B{$r}", (float) Money::fromCents($cents));
            $sheet->getStyle("B{$r}")->getNumberFormat()->setFormatCode(self::MONEY_FORMAT);
            $r++;
        }

        $this->autoSizeColumns($sheet, ['A', 'B', 'C', 'D']);
    }

    /**
     * @param  \Illuminate\Support\Collection<int, Transaction>  $transactions
     */
    private function buildTransactionsSheet(Worksheet $sheet, $transactions): void
    {
        $headers = ['Fecha', 'Tipo', 'Descripción', 'Cuenta', 'Cuenta Destino', 'Categoría', 'Monto', 'Moneda', 'Referencia', 'Notas'];
        $sheet->fromArray($headers, null, 'A1');
        $this->styleHeaderRow($sheet, 'A1:J1');

        $row = 2;
        foreach ($transactions as $tx) {
            $sheet->setCellValue("A{$row}", $tx->transaction_date->toDateString());
            $sheet->setCellValue("B{$row}", $tx->type->label());
            $sheet->setCellValueExplicit("C{$row}", TransactionCsvService::sanitizeCell($tx->description), DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("D{$row}", TransactionCsvService::sanitizeCell($tx->account?->name), DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("E{$row}", TransactionCsvService::sanitizeCell($tx->destinationAccount?->name), DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("F{$row}", TransactionCsvService::sanitizeCell($tx->category?->full_name), DataType::TYPE_STRING);
            $sheet->setCellValue("G{$row}", (float) $tx->amount);
            $sheet->getStyle("G{$row}")->getNumberFormat()->setFormatCode(self::MONEY_FORMAT);
            $sheet->setCellValue("H{$row}", $tx->currency);
            $sheet->setCellValueExplicit("I{$row}", TransactionCsvService::sanitizeCell($tx->reference), DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("J{$row}", TransactionCsvService::sanitizeCell($tx->notes), DataType::TYPE_STRING);
            $row++;
        }

        $sheet->setAutoFilter('A1:J'.max(1, $row - 1));
        $sheet->freezePane('A2');
        $this->autoSizeColumns($sheet, ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J']);
    }

    /**
     * @param  \Illuminate\Support\Collection<int, \App\Models\Account>  $accounts
     */
    private function buildAccountsSheet(Worksheet $sheet, $accounts): void
    {
        $headers = ['Cuenta', 'Tipo', 'Moneda', 'Saldo Inicial', 'Saldo Actual', 'Estado', 'Notas'];
        $sheet->fromArray($headers, null, 'A1');
        $this->styleHeaderRow($sheet, 'A1:G1');

        $row = 2;
        foreach ($accounts as $acc) {
            $sheet->setCellValueExplicit("A{$row}", TransactionCsvService::sanitizeCell($acc->name), DataType::TYPE_STRING);
            $sheet->setCellValue("B{$row}", $acc->type->label());
            $sheet->setCellValue("C{$row}", $acc->currency);
            $sheet->setCellValue("D{$row}", (float) $acc->initial_balance);
            $sheet->setCellValue("E{$row}", (float) $acc->current_balance);
            $sheet->getStyle("D{$row}:E{$row}")->getNumberFormat()->setFormatCode(self::MONEY_FORMAT);
            $sheet->setCellValue("F{$row}", $acc->is_active ? 'Activa' : 'Inactiva');
            $sheet->setCellValueExplicit("G{$row}", TransactionCsvService::sanitizeCell($acc->notes), DataType::TYPE_STRING);
            $row++;
        }

        $sheet->freezePane('A2');
        $this->autoSizeColumns($sheet, ['A', 'B', 'C', 'D', 'E', 'F', 'G']);
    }

    /**
     * @param  array<string, mixed>  $budgetSummary
     * @param  \Illuminate\Support\Collection<int, \App\Models\SavingsGoal>  $goals
     */
    private function buildPlanningSheet(Worksheet $sheet, array $budgetSummary, $goals): void
    {
        $sheet->setCellValue('A1', 'Presupuestos — '.$budgetSummary['monthLabel']);
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(12);

        $sheet->fromArray(['Categoría', 'Límite', 'Consumido', 'Disponible', 'Avance %', 'Estado'], null, 'A2');
        $this->styleHeaderRow($sheet, 'A2:F2');

        $row = 3;
        foreach ($budgetSummary['items'] as $item) {
            $sheet->setCellValueExplicit("A{$row}", TransactionCsvService::sanitizeCell($item['budget']->category?->full_name), DataType::TYPE_STRING);
            $sheet->setCellValue("B{$row}", (float) $item['limit']);
            $sheet->setCellValue("C{$row}", (float) $item['spent']);
            $sheet->setCellValue("D{$row}", (float) $item['remaining']);
            $sheet->getStyle("B{$row}:D{$row}")->getNumberFormat()->setFormatCode(self::MONEY_FORMAT);
            $sheet->setCellValue("E{$row}", $item['percentage'] / 100);
            $sheet->getStyle("E{$row}")->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_PERCENTAGE_00);
            $sheet->setCellValue("F{$row}", $item['status']->label());
            $row++;
        }

        $goalTitleRow = $row + 2;
        $sheet->setCellValue("A{$goalTitleRow}", 'Metas de Ahorro');
        $sheet->getStyle("A{$goalTitleRow}")->getFont()->setBold(true)->setSize(12);

        $goalHeaderRow = $goalTitleRow + 1;
        $sheet->fromArray(['Meta', 'Objetivo', 'Ahorrado', 'Faltante', 'Avance %', 'Estado'], null, "A{$goalHeaderRow}");
        $this->styleHeaderRow($sheet, "A{$goalHeaderRow}:F{$goalHeaderRow}");

        $r = $goalHeaderRow + 1;
        foreach ($goals as $goal) {
            $sheet->setCellValueExplicit("A{$r}", TransactionCsvService::sanitizeCell($goal->name), DataType::TYPE_STRING);
            $sheet->setCellValue("B{$r}", (float) $goal->target_amount);
            $sheet->setCellValue("C{$r}", (float) $goal->current_amount);
            $sheet->setCellValue("D{$r}", (float) $goal->remainingAmount());
            $sheet->getStyle("B{$r}:D{$r}")->getNumberFormat()->setFormatCode(self::MONEY_FORMAT);
            $sheet->setCellValue("E{$r}", $goal->progressPercentage() / 100);
            $sheet->getStyle("E{$r}")->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_PERCENTAGE_00);
            $sheet->setCellValue("F{$r}", $goal->status->label());
            $r++;
        }

        $this->autoSizeColumns($sheet, ['A', 'B', 'C', 'D', 'E', 'F']);
    }

    private function styleHeaderRow(Worksheet $sheet, string $range): void
    {
        $sheet->getStyle($range)->applyFromArray([
            'font' => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF0F766E']],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
            'borders' => [
                'bottom' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FFCBD5E1']],
            ],
        ]);
    }

    /**
     * @param  list<string>  $columns
     */
    private function autoSizeColumns(Worksheet $sheet, array $columns): void
    {
        foreach ($columns as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
    }
}
