<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\Transaction;
use App\Models\User;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class DashboardService
{
    /**
     * Construye el resumen del mes actual y los últimos movimientos filtrados.
     *
     * @param  array<string, mixed>  $filters
     * @return array{
     *     monthLabel: string,
     *     defaultCurrency: string,
     *     totalBalance: string,
     *     monthlyIncome: string,
     *     monthlyExpense: string,
     *     netBalance: string,
     *     accounts: Collection<int, Account>,
     *     recentTransactions: Collection<int, Transaction>
     * }
     */
    public function buildMonthlySummary(User $user, array $filters = [], ?CarbonImmutable $referenceDate = null): array
    {
        $now = $referenceDate ?? CarbonImmutable::now();
        $monthStart = $now->startOfMonth()->toDateString();
        $monthEnd = $now->endOfMonth()->toDateString();

        /** @var Collection<int, Account> $accounts */
        $accounts = $user->accounts()
            ->active()
            ->orderByDesc('current_balance')
            ->orderBy('name')
            ->get();

        $totalBalanceCents = 0;
        foreach ($accounts as $account) {
            $totalBalanceCents += Money::toCents((string) $account->current_balance);
        }

        // Ingresos y gastos del mes (excluye explícitamente transferencias)
        $monthlyTransactions = $user->transactions()
            ->whereBetween('transaction_date', [$monthStart, $monthEnd])
            ->whereIn('type', [TransactionType::Income->value, TransactionType::Expense->value])
            ->get(['type', 'amount']);

        $incomeCents = 0;
        $expenseCents = 0;

        foreach ($monthlyTransactions as $tx) {
            $amountCents = Money::toCents((string) $tx->amount);
            if ($tx->type === TransactionType::Income) {
                $incomeCents += $amountCents;
            } elseif ($tx->type === TransactionType::Expense) {
                $expenseCents += $amountCents;
            }
        }

        $recentTransactions = $this->filteredTransactionsQuery($user, $filters)
            ->limit(15)
            ->get();

        $monthsEs = [
            1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
            5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
            9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre',
        ];

        return [
            'monthLabel' => $monthsEs[$now->month].' '.$now->year,
            'defaultCurrency' => $user->default_currency ?: 'COP',
            'totalBalance' => Money::fromCents($totalBalanceCents),
            'monthlyIncome' => Money::fromCents($incomeCents),
            'monthlyExpense' => Money::fromCents($expenseCents),
            'netBalance' => Money::fromCents($incomeCents - $expenseCents),
            'accounts' => $accounts,
            'recentTransactions' => $recentTransactions,
        ];
    }

    /**
     * Consulta reutilizable y segura de movimientos filtrados por usuario.
     *
     * @param  array<string, mixed>  $filters
     * @return Builder<Transaction>
     */
    public function filteredTransactionsQuery(User $user, array $filters): Builder
    {
        $query = Transaction::query()
            ->where('user_id', $user->id)
            ->with(['account', 'destinationAccount', 'category.parent'])
            ->orderByDesc('transaction_date')
            ->orderByDesc('id');

        if (! empty($filters['date_from'])) {
            $query->whereDate('transaction_date', '>=', (string) $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $query->whereDate('transaction_date', '<=', (string) $filters['date_to']);
        }

        if (! empty($filters['account_id'])) {
            $accountId = (int) $filters['account_id'];
            $query->where(function (Builder $sub) use ($accountId): void {
                $sub->where('account_id', $accountId)
                    ->orWhere('destination_account_id', $accountId);
            });
        }

        if (! empty($filters['category_id'])) {
            $query->where('category_id', (int) $filters['category_id']);
        }

        if (! empty($filters['type'])) {
            $query->where('type', (string) $filters['type']);
        }

        if (! empty($filters['search'])) {
            $term = trim((string) $filters['search']);
            $query->where(function (Builder $sub) use ($term): void {
                $sub->where('description', 'like', "%{$term}%")
                    ->orWhere('notes', 'like', "%{$term}%")
                    ->orWhere('reference', 'like', "%{$term}%");
            });
        }

        return $query;
    }
}
