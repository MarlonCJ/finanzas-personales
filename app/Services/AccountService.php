<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\AccountType;
use App\Models\Account;
use App\Models\User;
use App\Support\Money;
use DomainException;
use Illuminate\Support\Facades\DB;

class AccountService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(User $user, array $data): Account
    {
        return DB::transaction(function () use ($user, $data): Account {
            $initialBalance = Money::fromCents(Money::toCents((string) ($data['initial_balance'] ?? '0')));

            $type = $data['type'] instanceof AccountType
                ? $data['type']
                : AccountType::from((string) $data['type']);

            $creditLimit = isset($data['credit_limit']) && $data['credit_limit'] !== ''
                ? Money::fromCents(Money::toCents((string) $data['credit_limit']))
                : null;

            return Account::create([
                'user_id' => $user->id,
                'name' => trim((string) $data['name']),
                'type' => $type,
                'currency' => strtoupper((string) ($data['currency'] ?? $user->default_currency ?? 'COP')),
                'initial_balance' => $initialBalance,
                'current_balance' => $initialBalance,
                'credit_limit' => $type === AccountType::CreditCard ? $creditLimit : null,
                'billing_day' => $type === AccountType::CreditCard && isset($data['billing_day']) && $data['billing_day'] !== ''
                    ? (int) $data['billing_day']
                    : null,
                'payment_due_day' => $type === AccountType::CreditCard && isset($data['payment_due_day']) && $data['payment_due_day'] !== ''
                    ? (int) $data['payment_due_day']
                    : null,
                'color' => (string) ($data['color'] ?? '#0f766e'),
                'icon' => (string) ($data['icon'] ?? 'wallet'),
                'is_active' => (bool) ($data['is_active'] ?? true),
                'notes' => isset($data['notes']) && trim((string) $data['notes']) !== ''
                    ? trim((string) $data['notes'])
                    : null,
            ]);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Account $account, array $data): Account
    {
        return DB::transaction(function () use ($account, $data): Account {
            /** @var Account $locked */
            $locked = Account::query()
                ->whereKey($account->id)
                ->lockForUpdate()
                ->firstOrFail();

            $newInitialBalance = array_key_exists('initial_balance', $data)
                ? Money::fromCents(Money::toCents((string) $data['initial_balance']))
                : (string) $locked->initial_balance;

            $initialDelta = Money::subtract($newInitialBalance, (string) $locked->initial_balance);
            $newCurrentBalance = Money::add((string) $locked->current_balance, $initialDelta);

            $type = array_key_exists('type', $data)
                ? ($data['type'] instanceof AccountType ? $data['type'] : AccountType::from((string) $data['type']))
                : $locked->type;

            $creditLimit = isset($data['credit_limit']) && $data['credit_limit'] !== ''
                ? Money::fromCents(Money::toCents((string) $data['credit_limit']))
                : null;

            $locked->update([
                'name' => trim((string) ($data['name'] ?? $locked->name)),
                'type' => $type,
                'currency' => strtoupper((string) ($data['currency'] ?? $locked->currency)),
                'initial_balance' => $newInitialBalance,
                'current_balance' => $newCurrentBalance,
                'credit_limit' => $type === AccountType::CreditCard ? $creditLimit : null,
                'billing_day' => $type === AccountType::CreditCard && isset($data['billing_day']) && $data['billing_day'] !== ''
                    ? (int) $data['billing_day']
                    : null,
                'payment_due_day' => $type === AccountType::CreditCard && isset($data['payment_due_day']) && $data['payment_due_day'] !== ''
                    ? (int) $data['payment_due_day']
                    : null,
                'color' => (string) ($data['color'] ?? $locked->color),
                'icon' => (string) ($data['icon'] ?? $locked->icon),
                'is_active' => array_key_exists('is_active', $data) ? (bool) $data['is_active'] : $locked->is_active,
                'notes' => array_key_exists('notes', $data)
                    ? (trim((string) ($data['notes'] ?? '')) !== '' ? trim((string) $data['notes']) : null)
                    : $locked->notes,
            ]);

            return $locked->refresh();
        });
    }

    public function delete(Account $account): void
    {
        DB::transaction(function () use ($account): void {
            /** @var Account $locked */
            $locked = Account::query()
                ->whereKey($account->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->hasAnyTransactions()) {
                throw new DomainException(
                    'No puedes eliminar una cuenta con movimientos registrados. Puedes desactivarla en su lugar.'
                );
            }

            $locked->delete();
        });
    }
}
