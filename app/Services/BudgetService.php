<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\BudgetStatus;
use App\Enums\CategoryType;
use App\Enums\TransactionType;
use App\Models\Budget;
use App\Models\Category;
use App\Models\User;
use App\Support\Money;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Support\Facades\DB;

class BudgetService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(User $user, array $data): Budget
    {
        return DB::transaction(function () use ($user, $data): Budget {
            $categoryId = (int) $data['category_id'];
            $year = (int) $data['year'];
            $month = (int) $data['month'];
            $amount = $this->normalizePositiveAmount((string) $data['amount']);

            $this->assertValidExpenseCategory($user->id, $categoryId);

            $exists = Budget::query()
                ->where('user_id', $user->id)
                ->where('category_id', $categoryId)
                ->where('year', $year)
                ->where('month', $month)
                ->exists();

            if ($exists) {
                throw new DomainException('Ya existe un presupuesto para esta categoría en el mes seleccionado.');
            }

            return Budget::create([
                'user_id' => $user->id,
                'category_id' => $categoryId,
                'year' => $year,
                'month' => $month,
                'amount' => $amount,
                'currency' => strtoupper((string) ($data['currency'] ?? $user->default_currency ?? 'COP')),
                'alert_threshold' => (int) ($data['alert_threshold'] ?? 80),
                'notes' => isset($data['notes']) && trim((string) $data['notes']) !== ''
                    ? trim((string) $data['notes'])
                    : null,
            ]);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Budget $budget, array $data): Budget
    {
        return DB::transaction(function () use ($budget, $data): Budget {
            /** @var Budget $locked */
            $locked = Budget::query()
                ->whereKey($budget->id)
                ->lockForUpdate()
                ->firstOrFail();

            $categoryId = (int) ($data['category_id'] ?? $locked->category_id);
            $year = (int) ($data['year'] ?? $locked->year);
            $month = (int) ($data['month'] ?? $locked->month);
            $amount = $this->normalizePositiveAmount((string) ($data['amount'] ?? $locked->amount));

            $this->assertValidExpenseCategory($locked->user_id, $categoryId);

            $duplicate = Budget::query()
                ->where('user_id', $locked->user_id)
                ->where('category_id', $categoryId)
                ->where('year', $year)
                ->where('month', $month)
                ->whereKeyNot($locked->id)
                ->exists();

            if ($duplicate) {
                throw new DomainException('Ya existe otro presupuesto para esta categoría en el mes seleccionado.');
            }

            $locked->update([
                'category_id' => $categoryId,
                'year' => $year,
                'month' => $month,
                'amount' => $amount,
                'alert_threshold' => (int) ($data['alert_threshold'] ?? $locked->alert_threshold),
                'notes' => array_key_exists('notes', $data)
                    ? (trim((string) ($data['notes'] ?? '')) !== '' ? trim((string) $data['notes']) : null)
                    : $locked->notes,
            ]);

            return $locked->refresh();
        });
    }

    public function delete(Budget $budget): void
    {
        DB::transaction(function () use ($budget): void {
            Budget::query()->whereKey($budget->id)->lockForUpdate()->delete();
        });
    }

    /**
     * Copia los presupuestos del mes inmediatamente anterior al mes/año indicado sin sobrescribir existentes.
     */
    public function copyFromPreviousMonth(User $user, int $year, int $month): int
    {
        return DB::transaction(function () use ($user, $year, $month): int {
            $targetDate = CarbonImmutable::create($year, $month, 1);
            $previousDate = $targetDate->subMonth();

            $previousBudgets = $user->budgets()
                ->where('year', $previousDate->year)
                ->where('month', $previousDate->month)
                ->get();

            if ($previousBudgets->isEmpty()) {
                return 0;
            }

            $existingCategoryIds = $user->budgets()
                ->where('year', $year)
                ->where('month', $month)
                ->pluck('category_id')
                ->all();

            $copied = 0;

            foreach ($previousBudgets as $prev) {
                if (in_array($prev->category_id, $existingCategoryIds, true)) {
                    continue;
                }

                Budget::create([
                    'user_id' => $user->id,
                    'category_id' => $prev->category_id,
                    'year' => $year,
                    'month' => $month,
                    'amount' => (string) $prev->amount,
                    'currency' => $prev->currency,
                    'alert_threshold' => $prev->alert_threshold,
                    'notes' => $prev->notes,
                ]);

                $copied++;
            }

            return $copied;
        });
    }

    /**
     * Calcula el progreso exacto de los presupuestos del usuario para un mes dado,
     * aplicando roll-up automático de subcategorías cuando el presupuesto es sobre una categoría padre.
     *
     * @return array{
     *     year: int,
     *     month: int,
     *     monthLabel: string,
     *     defaultCurrency: string,
     *     items: list<array{
     *         budget: Budget,
     *         limit: string,
     *         spent: string,
     *         remaining: string,
     *         percentage: float,
     *         barWidth: float,
     *         status: BudgetStatus
     *     }>,
     *     totalBudgeted: string,
     *     totalSpent: string,
     *     totalRemaining: string,
     *     overallPercentage: float,
     *     warningCount: int,
     *     exceededCount: int
     * }
     */
    public function getMonthlyProgress(User $user, int $year, int $month): array
    {
        $date = CarbonImmutable::create($year, $month, 1);
        $monthStart = $date->startOfMonth()->toDateString();
        $monthEnd = $date->endOfMonth()->toDateString();

        $budgets = $user->budgets()
            ->where('year', $year)
            ->where('month', $month)
            ->with(['category.parent', 'category.children'])
            ->get()
            ->sortBy(static fn (Budget $b): string => $b->category?->full_name ?? '')
            ->values();

        // Gastos del mes agrupados por category_id en centavos exactos
        $expensesByCategoryCents = [];
        $monthlyExpenses = $user->transactions()
            ->where('type', TransactionType::Expense->value)
            ->whereBetween('transaction_date', [$monthStart, $monthEnd])
            ->whereNotNull('category_id')
            ->get(['category_id', 'amount']);

        foreach ($monthlyExpenses as $tx) {
            $catId = (int) $tx->category_id;
            $expensesByCategoryCents[$catId] = ($expensesByCategoryCents[$catId] ?? 0) + Money::toCents((string) $tx->amount);
        }

        $items = [];
        $totalBudgetedCents = 0;
        $coveredCategoryIds = [];
        $warningCount = 0;
        $exceededCount = 0;

        foreach ($budgets as $budget) {
            $limitCents = Money::toCents((string) $budget->amount);
            $totalBudgetedCents += $limitCents;

            // Si es categoría padre, incluir gastos de sus subcategorías
            $targetCategoryIds = [$budget->category_id];
            if ($budget->category !== null && $budget->category->parent_id === null) {
                foreach ($budget->category->children as $child) {
                    $targetCategoryIds[] = $child->id;
                }
            }

            $spentCents = 0;
            foreach ($targetCategoryIds as $catId) {
                $spentCents += $expensesByCategoryCents[$catId] ?? 0;
                $coveredCategoryIds[$catId] = true;
            }

            $remainingCents = $limitCents - $spentCents;
            $percentage = $limitCents > 0 ? round(($spentCents / $limitCents) * 100, 1) : 0.0;

            if ($spentCents >= $limitCents) {
                $status = BudgetStatus::Exceeded;
                $exceededCount++;
            } elseif ($percentage >= (float) $budget->alert_threshold) {
                $status = BudgetStatus::Warning;
                $warningCount++;
            } else {
                $status = BudgetStatus::OnTrack;
            }

            $items[] = [
                'budget' => $budget,
                'limit' => Money::fromCents($limitCents),
                'spent' => Money::fromCents($spentCents),
                'remaining' => Money::fromCents($remainingCents),
                'percentage' => $percentage,
                'barWidth' => min(100.0, $percentage),
                'status' => $status,
            ];
        }

        // Gasto total sobre la unión de categorías presupuestadas (sin doble conteo padre+hijo)
        $totalSpentCents = 0;
        foreach (array_keys($coveredCategoryIds) as $catId) {
            $totalSpentCents += $expensesByCategoryCents[$catId] ?? 0;
        }

        $overallPercentage = $totalBudgetedCents > 0
            ? round(($totalSpentCents / $totalBudgetedCents) * 100, 1)
            : 0.0;

        $monthsEs = [
            1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
            5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
            9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre',
        ];

        return [
            'year' => $year,
            'month' => $month,
            'monthLabel' => $monthsEs[$month].' '.$year,
            'defaultCurrency' => $user->default_currency ?: 'COP',
            'items' => $items,
            'totalBudgeted' => Money::fromCents($totalBudgetedCents),
            'totalSpent' => Money::fromCents($totalSpentCents),
            'totalRemaining' => Money::fromCents($totalBudgetedCents - $totalSpentCents),
            'overallPercentage' => $overallPercentage,
            'warningCount' => $warningCount,
            'exceededCount' => $exceededCount,
        ];
    }

    private function normalizePositiveAmount(string $amount): string
    {
        $cents = Money::toCents($amount);

        if ($cents <= 0) {
            throw new DomainException('El monto del presupuesto debe ser mayor a cero.');
        }

        return Money::fromCents($cents);
    }

    private function assertValidExpenseCategory(int $userId, int $categoryId): void
    {
        $category = Category::query()
            ->whereKey($categoryId)
            ->where('user_id', $userId)
            ->first();

        if ($category === null) {
            throw new DomainException('La categoría seleccionada no pertenece al usuario.');
        }

        if ($category->type !== CategoryType::Expense) {
            throw new DomainException('Solo se pueden crear presupuestos para categorías de gasto.');
        }
    }
}
