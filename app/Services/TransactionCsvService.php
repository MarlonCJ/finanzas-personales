<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\CategoryType;
use App\Enums\TransactionType;
use App\Models\Transaction;
use App\Models\User;
use DomainException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TransactionCsvService
{
    public function __construct(
        private readonly DashboardService $dashboardService,
        private readonly TransactionService $transactionService
    ) {}

    /**
     * Neutraliza fórmulas potencialmente maliciosas (CSV Formula Injection / CWE-1236).
     */
    public static function sanitizeCell(?string $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        if (preg_match('/^[=+\-@\t\r]/', $value) === 1) {
            return "'".$value;
        }

        return $value;
    }

    /**
     * Exporta movimientos filtrados a CSV UTF-8 con BOM compatible con Excel.
     *
     * @param  array<string, mixed>  $filters
     */
    public function streamExport(User $user, array $filters): StreamedResponse
    {
        $filename = 'movimientos-'.now()->format('Y-m-d_His').'.csv';

        return response()->streamDownload(function () use ($user, $filters): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            // BOM UTF-8 para tildes y ñ en Excel Windows
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Fecha',
                'Tipo',
                'Descripcion',
                'Cuenta',
                'Cuenta Destino',
                'Categoria',
                'Monto',
                'Moneda',
                'Referencia',
                'Notas',
            ]);

            $this->dashboardService
                ->filteredTransactionsQuery($user, $filters)
                ->chunk(200, function ($transactions) use ($handle): void {
                    /** @var Transaction $tx */
                    foreach ($transactions as $tx) {
                        fputcsv($handle, [
                            $tx->transaction_date->toDateString(),
                            $tx->type->label(),
                            self::sanitizeCell($tx->description),
                            self::sanitizeCell($tx->account?->name),
                            self::sanitizeCell($tx->destinationAccount?->name),
                            self::sanitizeCell($tx->category?->full_name),
                            (string) $tx->amount,
                            $tx->currency,
                            self::sanitizeCell($tx->reference),
                            self::sanitizeCell($tx->notes),
                        ]);
                    }
                });

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Descarga una plantilla CSV lista para importar movimientos.
     */
    public function streamTemplate(): StreamedResponse
    {
        return response()->streamDownload(function (): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['fecha', 'tipo', 'cuenta', 'categoria', 'monto', 'descripcion', 'referencia', 'notas']);
            fputcsv($handle, [now()->toDateString(), 'gasto', 'Efectivo', 'Alimentación', '45000.00', 'Almuerzo ejemplo', 'FAC-001', 'Nota opcional']);
            fputcsv($handle, [now()->toDateString(), 'ingreso', 'Bancolombia', 'Salario', '1500000.00', 'Quincena ejemplo', '', '']);

            fclose($handle);
        }, 'plantilla-movimientos.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Importa movimientos desde un archivo CSV de forma atómica (todo o nada).
     */
    public function importFromFile(User $user, UploadedFile $file): int
    {
        $path = $file->getRealPath();
        if ($path === false || ! is_readable($path)) {
            throw new DomainException('No se pudo leer el archivo CSV cargado.');
        }

        $handle = fopen($path, 'r');
        if ($handle === false) {
            throw new DomainException('No se pudo abrir el archivo CSV.');
        }

        try {
            $firstLine = fgets($handle);
            if ($firstLine === false) {
                throw new DomainException('El archivo CSV está vacío.');
            }

            // Remover BOM UTF-8 si existe y detectar delimitador (, o ;)
            $cleanFirstLine = preg_replace('/^\xEF\xBB\xBF/', '', $firstLine) ?? $firstLine;
            $delimiter = substr_count($cleanFirstLine, ';') > substr_count($cleanFirstLine, ',') ? ';' : ',';

            $headers = array_map(
                static fn (?string $h): string => mb_strtolower(trim((string) $h)),
                str_getcsv($cleanFirstLine, $delimiter)
            );

            $requiredHeaders = ['fecha', 'tipo', 'cuenta', 'categoria', 'monto', 'descripcion'];
            $missing = array_diff($requiredHeaders, $headers);
            if ($missing !== []) {
                throw new DomainException(
                    'Faltan columnas obligatorias en el encabezado CSV: '.implode(', ', $missing)
                );
            }

            $accountsByName = $user->accounts()
                ->get(['id', 'name'])
                ->keyBy(static fn ($a): string => mb_strtolower(trim($a->name)));

            $categories = $user->categories()->get(['id', 'name', 'type']);
            $categoriesByKey = [];
            foreach ($categories as $cat) {
                $key = $cat->type->value.'|'.mb_strtolower(trim($cat->name));
                $categoriesByKey[$key] = $cat->id;
            }

            $rowsToCreate = [];
            $lineNumber = 1;

            while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
                $lineNumber++;
                if ($row === [null] || count(array_filter($row, static fn (?string $v): bool => trim((string) $v) !== '')) === 0) {
                    continue;
                }

                $assoc = [];
                foreach ($headers as $idx => $col) {
                    $assoc[$col] = isset($row[$idx]) ? trim((string) $row[$idx]) : '';
                }

                $type = $this->parseType($assoc['tipo'] ?? '', $lineNumber);
                $date = $this->parseDate($assoc['fecha'] ?? '', $lineNumber);
                $amount = $this->parseAmount($assoc['monto'] ?? '', $lineNumber);
                $description = $assoc['descripcion'] ?? '';

                if ($description === '') {
                    throw new DomainException("Fila {$lineNumber}: la descripción es obligatoria.");
                }

                $accountKey = mb_strtolower($assoc['cuenta'] ?? '');
                $account = $accountsByName->get($accountKey);
                if ($account === null) {
                    throw new DomainException("Fila {$lineNumber}: no se encontró la cuenta '{$assoc['cuenta']}'.");
                }

                $expectedCategoryType = $type === TransactionType::Income ? CategoryType::Income->value : CategoryType::Expense->value;
                $categoryKey = $expectedCategoryType.'|'.mb_strtolower($assoc['categoria'] ?? '');
                $categoryId = $categoriesByKey[$categoryKey] ?? null;

                if ($categoryId === null) {
                    throw new DomainException("Fila {$lineNumber}: no se encontró la categoría de {$type->label()} '{$assoc['categoria']}'.");
                }

                $rowsToCreate[] = [
                    'type' => $type->value,
                    'account_id' => $account->id,
                    'category_id' => $categoryId,
                    'amount' => $amount,
                    'transaction_date' => $date,
                    'description' => mb_substr($description, 0, 255),
                    'reference' => isset($assoc['referencia']) && $assoc['referencia'] !== '' ? mb_substr($assoc['referencia'], 0, 100) : null,
                    'notes' => isset($assoc['notas']) && $assoc['notas'] !== '' ? mb_substr($assoc['notas'], 0, 1000) : null,
                ];
            }

            if ($rowsToCreate === []) {
                throw new DomainException('El archivo CSV no contiene filas de movimientos para importar.');
            }

            DB::transaction(function () use ($user, $rowsToCreate): void {
                foreach ($rowsToCreate as $payload) {
                    $this->transactionService->create($user, $payload);
                }
            });

            return count($rowsToCreate);
        } finally {
            fclose($handle);
        }
    }

    private function parseType(string $raw, int $line): TransactionType
    {
        return match (mb_strtolower(trim($raw))) {
            'income', 'ingreso' => TransactionType::Income,
            'expense', 'gasto' => TransactionType::Expense,
            default => throw new DomainException("Fila {$line}: tipo inválido '{$raw}'. Usa 'ingreso' o 'gasto'."),
        };
    }

    private function parseDate(string $raw, int $line): string
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw) !== 1) {
            throw new DomainException("Fila {$line}: fecha inválida '{$raw}'. Usa el formato AAAA-MM-DD.");
        }

        [$y, $m, $d] = array_map('intval', explode('-', $raw));
        if (! checkdate($m, $d, $y)) {
            throw new DomainException("Fila {$line}: fecha inexistente '{$raw}'.");
        }

        return $raw;
    }

    private function parseAmount(string $raw, int $line): string
    {
        $normalized = str_replace(',', '.', trim($raw));
        if (preg_match('/^\d+(?:\.\d{1,2})?$/', $normalized) !== 1 || (float) $normalized <= 0) {
            throw new DomainException("Fila {$line}: monto inválido '{$raw}'. Debe ser positivo con máximo 2 decimales.");
        }

        return $normalized;
    }
}
