<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\SavingsGoalStatus;
use App\Enums\TransactionType;
use App\Models\Transaction;
use App\Models\User;
use App\Support\Money;
use Carbon\CarbonImmutable;

class AnalyticsService
{
    private const MONTHS_SHORT = [
        1 => 'Ene', 2 => 'Feb', 3 => 'Mar', 4 => 'Abr',
        5 => 'May', 6 => 'Jun', 7 => 'Jul', 8 => 'Ago',
        9 => 'Sep', 10 => 'Oct', 11 => 'Nov', 12 => 'Dic',
    ];

    private const MONTHS_FULL = [
        1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
        5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
        9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre',
    ];

    public function __construct(
        private readonly BudgetService $budgetService
    ) {}

    /**
     * Construye todos los datos de trazabilidad, gráficos y recomendaciones financieras.
     *
     * @return array<string, mixed>
     */
    public function buildReport(User $user, int $months = 6, ?CarbonImmutable $referenceDate = null): array
    {
        $months = in_array($months, [3, 6, 12], true) ? $months : 6;
        $now = $referenceDate ?? CarbonImmutable::now();
        $rangeStart = $now->subMonths($months - 1)->startOfMonth();
        $rangeEnd = $now->endOfMonth();

        // Inicializar cubetas mensuales en orden cronológico
        $buckets = [];
        for ($i = $months - 1; $i >= 0; $i--) {
            $cursor = $now->subMonths($i)->startOfMonth();
            $key = $cursor->format('Y-m');
            $buckets[$key] = [
                'key' => $key,
                'short_label' => self::MONTHS_SHORT[$cursor->month],
                'label' => self::MONTHS_FULL[$cursor->month].' '.$cursor->year,
                'income_cents' => 0,
                'expense_cents' => 0,
            ];
        }

        // Consultar ingresos y gastos del rango (excluye transferencias)
        $transactions = $user->transactions()
            ->with('category')
            ->whereBetween('transaction_date', [$rangeStart->toDateString(), $rangeEnd->toDateString()])
            ->whereIn('type', [TransactionType::Income->value, TransactionType::Expense->value])
            ->get(['type', 'amount', 'transaction_date', 'category_id']);

        $expenseCategoriesMap = [];
        $incomeCategoriesMap = [];
        $totalIncomeCents = 0;
        $totalExpenseCents = 0;

        /** @var Transaction $tx */
        foreach ($transactions as $tx) {
            $ym = $tx->transaction_date->format('Y-m');
            $cents = Money::toCents((string) $tx->amount);
            $catId = $tx->category_id ?? 0;
            $catName = $tx->category?->name ?? 'Sin categoría';
            $catColor = $tx->category?->color ?: '#64748b';
            $catIcon = $tx->category?->icon ?: 'tag';

            if ($tx->type === TransactionType::Income) {
                $totalIncomeCents += $cents;
                if (isset($buckets[$ym])) {
                    $buckets[$ym]['income_cents'] += $cents;
                }
                if (! isset($incomeCategoriesMap[$catId])) {
                    $incomeCategoriesMap[$catId] = [
                        'id' => $catId,
                        'name' => $catName,
                        'color' => $catColor,
                        'icon' => $catIcon,
                        'cents' => 0,
                        'count' => 0,
                    ];
                }
                $incomeCategoriesMap[$catId]['cents'] += $cents;
                $incomeCategoriesMap[$catId]['count']++;
            } elseif ($tx->type === TransactionType::Expense) {
                $totalExpenseCents += $cents;
                if (isset($buckets[$ym])) {
                    $buckets[$ym]['expense_cents'] += $cents;
                }
                if (! isset($expenseCategoriesMap[$catId])) {
                    $expenseCategoriesMap[$catId] = [
                        'id' => $catId,
                        'name' => $catName,
                        'color' => $catColor,
                        'icon' => $catIcon,
                        'cents' => 0,
                        'count' => 0,
                    ];
                }
                $expenseCategoriesMap[$catId]['cents'] += $cents;
                $expenseCategoriesMap[$catId]['count']++;
            }
        }

        // Serie mensual con acumulado y estado positivo/negativo
        $monthlySeries = [];
        $cumulativeNetCents = 0;
        $positiveMonths = 0;
        $negativeMonths = 0;
        $maxBarValue = 0.0;
        $maxAbsNet = 0.0;

        foreach ($buckets as $bucket) {
            $netCents = $bucket['income_cents'] - $bucket['expense_cents'];
            $cumulativeNetCents += $netCents;

            if ($netCents > 0) {
                $positiveMonths++;
                $status = 'positive';
            } elseif ($netCents < 0) {
                $negativeMonths++;
                $status = 'negative';
            } else {
                $status = 'neutral';
            }

            $savingsRate = $bucket['income_cents'] > 0
                ? round(($netCents / $bucket['income_cents']) * 100, 1)
                : ($bucket['expense_cents'] > 0 ? -100.0 : 0.0);

            $income = $bucket['income_cents'] / 100;
            $expense = $bucket['expense_cents'] / 100;
            $net = $netCents / 100;

            $maxBarValue = max($maxBarValue, $income, $expense);
            $maxAbsNet = max($maxAbsNet, abs($net));

            $currency = $user->default_currency ?: 'COP';
            $monthlySeries[] = [
                'key' => $bucket['key'],
                'short_label' => $bucket['short_label'],
                'label' => $bucket['label'],
                'income' => $income,
                'expense' => $expense,
                'net' => $net,
                'cumulative_net' => $cumulativeNetCents / 100,
                'income_formatted' => Money::format(Money::fromCents($bucket['income_cents']), $currency),
                'expense_formatted' => Money::format(Money::fromCents($bucket['expense_cents']), $currency),
                'net_formatted' => Money::format(Money::fromCents($netCents), $currency),
                'savings_rate' => $savingsRate,
                'status' => $status,
            ];
        }

        $expenseByCategory = $this->formatCategoryBreakdown($expenseCategoriesMap, $totalExpenseCents);
        $incomeByCategory = $this->formatCategoryBreakdown($incomeCategoriesMap, $totalIncomeCents);

        // Metas de ahorro
        $activeGoals = $user->savingsGoals()
            ->where('status', SavingsGoalStatus::Active->value)
            ->get(['target_amount', 'current_amount']);

        $goalsSavedCents = 0;
        $goalsTargetCents = 0;
        foreach ($activeGoals as $goal) {
            $goalsSavedCents += Money::toCents((string) $goal->current_amount);
            $goalsTargetCents += Money::toCents((string) $goal->target_amount);
        }
        $goalsProgressPct = $goalsTargetCents > 0
            ? min(100, (int) round(($goalsSavedCents / $goalsTargetCents) * 100))
            : 0;

        // Salud financiera global
        $netTotalCents = $totalIncomeCents - $totalExpenseCents;
        $overallSavingsRate = $totalIncomeCents > 0
            ? round(($netTotalCents / $totalIncomeCents) * 100, 1)
            : ($totalExpenseCents > 0 ? -100.0 : 0.0);

        $health = $this->evaluateHealth(
            $totalIncomeCents,
            $totalExpenseCents,
            $overallSavingsRate,
            $positiveMonths,
            $negativeMonths
        );

        // Presupuestos del mes actual para recomendaciones
        $budgetSummary = $this->budgetService->getMonthlyProgress($user, (int) $now->year, (int) $now->month);

        $recommendations = $this->buildRecommendations(
            $totalIncomeCents,
            $totalExpenseCents,
            $overallSavingsRate,
            $monthlySeries,
            $expenseByCategory,
            $activeGoals->count(),
            $goalsProgressPct,
            $budgetSummary
        );

        return [
            'months' => $months,
            'defaultCurrency' => $user->default_currency ?: 'COP',
            'rangeLabel' => self::MONTHS_SHORT[$rangeStart->month].' '.$rangeStart->year.' — '.self::MONTHS_SHORT[$rangeEnd->month].' '.$rangeEnd->year,
            'summary' => [
                'total_income' => Money::fromCents($totalIncomeCents),
                'total_expense' => Money::fromCents($totalExpenseCents),
                'net_savings' => Money::fromCents($netTotalCents),
                'net_is_positive' => $netTotalCents >= 0,
                'savings_rate' => $overallSavingsRate,
                'avg_monthly_income' => Money::fromCents((int) round($totalIncomeCents / $months)),
                'avg_monthly_expense' => Money::fromCents((int) round($totalExpenseCents / $months)),
                'positive_months' => $positiveMonths,
                'negative_months' => $negativeMonths,
                'goals_count' => $activeGoals->count(),
                'goals_saved' => Money::fromCents($goalsSavedCents),
                'goals_target' => Money::fromCents($goalsTargetCents),
                'goals_progress_pct' => $goalsProgressPct,
                'transactions_count' => $transactions->count(),
            ],
            'health' => $health,
            'monthlySeries' => $monthlySeries,
            'maxBarValue' => $maxBarValue > 0 ? $maxBarValue : 1.0,
            'maxAbsNet' => $maxAbsNet > 0 ? $maxAbsNet : 1.0,
            'expenseByCategory' => $expenseByCategory,
            'incomeByCategory' => $incomeByCategory,
            'recommendations' => $recommendations,
        ];
    }

    /**
     * @param  array<int, array{id: int, name: string, color: string, icon: string, cents: int, count: int}>  $map
     * @return list<array{id: int, name: string, color: string, icon: string, amount: float, formatted: string, percentage: float, count: int}>
     */
    private function formatCategoryBreakdown(array $map, int $totalCents): array
    {
        usort($map, static fn (array $a, array $b): int => $b['cents'] <=> $a['cents']);

        $result = [];
        foreach ($map as $item) {
            $pct = $totalCents > 0 ? round(($item['cents'] / $totalCents) * 100, 1) : 0.0;
            $result[] = [
                'id' => $item['id'],
                'name' => $item['name'],
                'color' => $item['color'],
                'icon' => $item['icon'],
                'amount' => $item['cents'] / 100,
                'formatted' => Money::fromCents($item['cents']),
                'percentage' => $pct,
                'count' => $item['count'],
            ];
        }

        return $result;
    }

    /**
     * @return array{status: string, score: int, badge: string, title: string, description: string}
     */
    private function evaluateHealth(
        int $incomeCents,
        int $expenseCents,
        float $savingsRate,
        int $positiveMonths,
        int $negativeMonths
    ): array {
        if ($incomeCents === 0 && $expenseCents === 0) {
            return [
                'status' => 'neutral',
                'score' => 50,
                'badge' => 'Sin datos suficientes',
                'title' => 'Comienza registrando tus movimientos',
                'description' => 'A medida que registres ingresos y gastos verás aquí tu calificación financiera y la evolución real de tu ahorro.',
            ];
        }

        if ($incomeCents < $expenseCents) {
            $score = max(15, (int) round(45 + max(-30, $savingsRate * 0.4)));

            return [
                'status' => 'negative',
                'score' => $score,
                'badge' => 'Finanzas en negativo',
                'title' => 'Tus gastos superan tus ingresos en este periodo',
                'description' => 'Conviene revisar tus categorías principales de gasto y fijar presupuestos mensuales para volver a terreno positivo.',
            ];
        }

        if ($savingsRate >= 20.0 && $positiveMonths >= $negativeMonths) {
            $score = min(100, (int) round(75 + min(25, ($savingsRate - 15) * 0.8)));

            return [
                'status' => 'excellent',
                'score' => $score,
                'badge' => 'Finanzas muy saludables',
                'title' => '¡Excelente disciplina de ahorro!',
                'description' => "Estás ahorrando el {$savingsRate}% de tus ingresos. Puedes destinar parte de este excedente a tus metas de ahorro.",
            ];
        }

        if ($savingsRate >= 10.0) {
            $score = (int) round(65 + ($savingsRate - 10) * 1.0);

            return [
                'status' => 'positive',
                'score' => $score,
                'badge' => 'Finanzas positivas',
                'title' => 'Vas por buen camino',
                'description' => "Mantienes un balance positivo con {$savingsRate}% de ahorro. Intenta acercarte al 20% optimizando gastos hormiga.",
            ];
        }

        return [
            'status' => 'warning',
            'score' => 55,
            'badge' => 'Margen ajustado',
            'title' => 'Balance positivo pero con poco margen de ahorro',
            'description' => "Tu tasa de ahorro es de {$savingsRate}%. Un imprevisto podría llevarte a negativo; crea un fondo de emergencia.",
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $monthlySeries
     * @param  list<array<string, mixed>>  $expenseByCategory
     * @param  array<string, mixed>  $budgetSummary
     * @return list<array{level: string, title: string, body: string, action_label: string, action_route: string}>
     */
    private function buildRecommendations(
        int $incomeCents,
        int $expenseCents,
        float $savingsRate,
        array $monthlySeries,
        array $expenseByCategory,
        int $activeGoalsCount,
        int $goalsProgressPct,
        array $budgetSummary
    ): array {
        $recs = [];

        if ($incomeCents === 0 && $expenseCents === 0) {
            return [
                [
                    'level' => 'info',
                    'title' => 'Registra tus primeros ingresos y gastos',
                    'body' => 'Anota tus movimientos del mes actual para activar las gráficas de tendencia, distribución por categoría y alertas inteligentes.',
                    'action_label' => 'Registrar movimiento',
                    'action_route' => 'transactions.create',
                ],
                [
                    'level' => 'info',
                    'title' => 'Define tus presupuestos mensuales',
                    'body' => 'Establecer un tope para alimentación, transporte y entretenimiento te ayudará a detectar excesos antes de fin de mes.',
                    'action_label' => 'Configurar presupuestos',
                    'action_route' => 'budgets.index',
                ],
            ];
        }

        // 1. Balance negativo o ahorro bajo/alto
        if ($expenseCents > $incomeCents) {
            $gap = Money::fromCents($expenseCents - $incomeCents);
            $recs[] = [
                'level' => 'danger',
                'title' => 'Prioridad: reduce el déficit del periodo',
                'body' => "Tus gastos superaron tus ingresos por {$gap}. Revisa las categorías con mayor peso y pausa gastos no esenciales este mes.",
                'action_label' => 'Revisar movimientos',
                'action_route' => 'transactions.index',
            ];
        } elseif ($savingsRate < 15.0) {
            $recs[] = [
                'level' => 'warning',
                'title' => 'Aumenta tu tasa de ahorro hacia el 20%',
                'body' => "Actualmente ahorras el {$savingsRate}% de tus ingresos. Aplicar la regla 50/30/20 (50% necesidades, 30% gustos, 20% ahorro) te dará mayor estabilidad.",
                'action_label' => 'Ajustar presupuestos',
                'action_route' => 'budgets.index',
            ];
        } else {
            $recs[] = [
                'level' => 'success',
                'title' => 'Buen ritmo de ahorro neto',
                'body' => "Has conservado el {$savingsRate}% de tus ingresos en este periodo. Considera transferir una parte fija a una meta de ahorro o inversión.",
                'action_label' => 'Aportar a una meta',
                'action_route' => 'goals.index',
            ];
        }

        // 2. Concentración de gastos en una sola categoría
        if (isset($expenseByCategory[0]) && $expenseByCategory[0]['percentage'] >= 35.0) {
            $top = $expenseByCategory[0];
            $recs[] = [
                'level' => 'warning',
                'title' => "Alta concentración en «{$top['name']}»",
                'body' => "Esta categoría representa el {$top['percentage']}% de todos tus gastos ({$top['formatted']}). Fijarle un presupuesto mensual te ayudará a controlarla.",
                'action_label' => 'Crear presupuesto',
                'action_route' => 'budgets.index',
            ];
        }

        // 3. Variación entre el último mes y el anterior
        $count = count($monthlySeries);
        if ($count >= 2) {
            $last = $monthlySeries[$count - 1];
            $prev = $monthlySeries[$count - 2];
            if ($prev['expense'] > 0 && $last['expense'] > 0) {
                $diffPct = round((($last['expense'] - $prev['expense']) / $prev['expense']) * 100, 1);
                if ($diffPct >= 15.0) {
                    $recs[] = [
                        'level' => 'warning',
                        'title' => "Tus gastos subieron {$diffPct}% frente al mes anterior",
                        'body' => "En {$last['label']} gastaste más que en {$prev['label']}. Verifica si fueron pagos puntuales o gastos recurrentes nuevos.",
                        'action_label' => 'Ver recurrentes',
                        'action_route' => 'recurring.index',
                    ];
                } elseif ($diffPct <= -10.0) {
                    $drop = abs($diffPct);
                    $recs[] = [
                        'level' => 'success',
                        'title' => "¡Redujiste tus gastos un {$drop}% este mes!",
                        'body' => "En {$last['label']} gastaste menos que en {$prev['label']}. Aprovecha ese ahorro extra para acercarte a tus metas.",
                        'action_label' => 'Ver metas de ahorro',
                        'action_route' => 'goals.index',
                    ];
                }
            }
        }

        // 4. Alertas de presupuestos actuales
        $exceededCount = (int) ($budgetSummary['exceededCount'] ?? 0);
        if ($exceededCount > 0) {
            $recs[] = [
                'level' => 'danger',
                'title' => "Tienes {$exceededCount} presupuesto(s) excedido(s) este mes",
                'body' => 'Ya superaste el límite asignado en una o más categorías. Revisa el módulo de Presupuestos para reajustar tus gastos.',
                'action_label' => 'Ir a presupuestos',
                'action_route' => 'budgets.index',
            ];
        }

        // 5. Metas de ahorro
        if ($activeGoalsCount === 0) {
            $recs[] = [
                'level' => 'info',
                'title' => 'Crea tu primera meta de ahorro',
                'body' => 'Tener un objetivo concreto (fondo de emergencia, viaje o compra importante) multiplica la constancia de ahorro.',
                'action_label' => 'Crear meta',
                'action_route' => 'goals.index',
            ];
        } elseif ($goalsProgressPct < 50) {
            $recs[] = [
                'level' => 'info',
                'title' => "Progreso de metas de ahorro: {$goalsProgressPct}%",
                'body' => 'Automatiza aportes pequeños cada quincena o mes para mantener tus metas avanzando de forma constante.',
                'action_label' => 'Ver mis metas',
                'action_route' => 'goals.index',
            ];
        }

        return array_slice($recs, 0, 5);
    }
}
