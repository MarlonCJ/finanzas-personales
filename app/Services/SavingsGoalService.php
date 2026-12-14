<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\SavingsGoalStatus;
use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\SavingsGoal;
use App\Models\User;
use App\Support\Money;
use DomainException;
use Illuminate\Support\Facades\DB;

class SavingsGoalService
{
    public function __construct(
        private readonly TransactionService $transactionService
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(User $user, array $data): SavingsGoal
    {
        return DB::transaction(function () use ($user, $data): SavingsGoal {
            $targetAmount = $this->normalizePositiveAmount((string) $data['target_amount']);
            $currentAmount = Money::fromCents(max(0, Money::toCents((string) ($data['current_amount'] ?? '0'))));

            $accountId = isset($data['account_id']) && $data['account_id'] !== ''
                ? (int) $data['account_id']
                : null;

            $currency = $user->default_currency ?: 'COP';
            if ($accountId !== null) {
                $account = $this->assertUserAccount($user->id, $accountId);
                $currency = $account->currency;
            }

            $status = Money::compare($currentAmount, $targetAmount) >= 0
                ? SavingsGoalStatus::Completed
                : SavingsGoalStatus::Active;

            return SavingsGoal::create([
                'user_id' => $user->id,
                'account_id' => $accountId,
                'name' => trim((string) $data['name']),
                'target_amount' => $targetAmount,
                'current_amount' => $currentAmount,
                'currency' => $currency,
                'target_date' => isset($data['target_date']) && $data['target_date'] !== '' ? (string) $data['target_date'] : null,
                'status' => $status,
                'color' => (string) ($data['color'] ?? '#0d9488'),
                'notes' => isset($data['notes']) && trim((string) $data['notes']) !== '' ? trim((string) $data['notes']) : null,
            ]);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(SavingsGoal $goal, array $data): SavingsGoal
    {
        return DB::transaction(function () use ($goal, $data): SavingsGoal {
            /** @var SavingsGoal $locked */
            $locked = SavingsGoal::query()
                ->whereKey($goal->id)
                ->lockForUpdate()
                ->firstOrFail();

            $targetAmount = $this->normalizePositiveAmount((string) ($data['target_amount'] ?? $locked->target_amount));
            $accountId = array_key_exists('account_id', $data)
                ? ($data['account_id'] !== null && $data['account_id'] !== '' ? (int) $data['account_id'] : null)
                : $locked->account_id;

            $currency = $locked->currency;
            if ($accountId !== null) {
                $account = $this->assertUserAccount($locked->user_id, $accountId);
                $currency = $account->currency;
            }

            $status = $locked->status;
            if (isset($data['status'])) {
                $status = $data['status'] instanceof SavingsGoalStatus
                    ? $data['status']
                    : SavingsGoalStatus::from((string) $data['status']);
            } elseif ($status !== SavingsGoalStatus::Cancelled) {
                $status = Money::compare((string) $locked->current_amount, $targetAmount) >= 0
                    ? SavingsGoalStatus::Completed
                    : SavingsGoalStatus::Active;
            }

            $locked->update([
                'account_id' => $accountId,
                'name' => trim((string) ($data['name'] ?? $locked->name)),
                'target_amount' => $targetAmount,
                'currency' => $currency,
                'target_date' => array_key_exists('target_date', $data)
                    ? ($data['target_date'] !== null && $data['target_date'] !== '' ? (string) $data['target_date'] : null)
                    : $locked->target_date?->toDateString(),
                'status' => $status,
                'color' => (string) ($data['color'] ?? $locked->color),
                'notes' => array_key_exists('notes', $data)
                    ? (trim((string) ($data['notes'] ?? '')) !== '' ? trim((string) $data['notes']) : null)
                    : $locked->notes,
            ]);

            return $locked->refresh();
        });
    }

    /**
     * Registra un aporte atómico a la meta. Si se indica cuenta origen y la meta tiene cuenta destino distinta,
     * genera automáticamente una transferencia real entre cuentas propias.
     */
    public function contribute(SavingsGoal $goal, string $amount, ?int $fromAccountId = null): SavingsGoal
    {
        return DB::transaction(function () use ($goal, $amount, $fromAccountId): SavingsGoal {
            /** @var SavingsGoal $locked */
            $locked = SavingsGoal::query()
                ->whereKey($goal->id)
                ->with('user')
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status === SavingsGoalStatus::Cancelled) {
                throw new DomainException('No puedes aportar a una meta cancelada.');
            }

            $normalized = $this->normalizePositiveAmount($amount);

            if ($fromAccountId !== null) {
                $this->assertUserAccount($locked->user_id, $fromAccountId);

                if ($locked->account_id !== null && $locked->account_id !== $fromAccountId) {
                    /** @var User $user */
                    $user = $locked->user;

                    $this->transactionService->create($user, [
                        'type' => TransactionType::Transfer->value,
                        'account_id' => $fromAccountId,
                        'destination_account_id' => $locked->account_id,
                        'amount' => $normalized,
                        'transaction_date' => now()->toDateString(),
                        'description' => 'Aporte a meta: '.$locked->name,
                        'reference' => 'Meta #'.$locked->id,
                    ]);
                }
            }

            $newCurrent = Money::add((string) $locked->current_amount, $normalized);
            $newStatus = Money::compare($newCurrent, (string) $locked->target_amount) >= 0
                ? SavingsGoalStatus::Completed
                : SavingsGoalStatus::Active;

            $locked->update([
                'current_amount' => $newCurrent,
                'status' => $newStatus,
            ]);

            return $locked->refresh();
        });
    }

    /**
     * Retira fondos acumulados de la meta atómicamente.
     */
    public function withdraw(SavingsGoal $goal, string $amount): SavingsGoal
    {
        return DB::transaction(function () use ($goal, $amount): SavingsGoal {
            /** @var SavingsGoal $locked */
            $locked = SavingsGoal::query()
                ->whereKey($goal->id)
                ->lockForUpdate()
                ->firstOrFail();

            $normalized = $this->normalizePositiveAmount($amount);

            if (Money::compare($normalized, (string) $locked->current_amount) > 0) {
                throw new DomainException('No puedes retirar un monto mayor al acumulado en la meta.');
            }

            $newCurrent = Money::subtract((string) $locked->current_amount, $normalized);
            $newStatus = $locked->status === SavingsGoalStatus::Cancelled
                ? SavingsGoalStatus::Cancelled
                : (Money::compare($newCurrent, (string) $locked->target_amount) >= 0
                    ? SavingsGoalStatus::Completed
                    : SavingsGoalStatus::Active);

            $locked->update([
                'current_amount' => $newCurrent,
                'status' => $newStatus,
            ]);

            return $locked->refresh();
        });
    }

    public function delete(SavingsGoal $goal): void
    {
        DB::transaction(function () use ($goal): void {
            SavingsGoal::query()->whereKey($goal->id)->lockForUpdate()->delete();
        });
    }

    private function normalizePositiveAmount(string $amount): string
    {
        $cents = Money::toCents($amount);

        if ($cents <= 0) {
            throw new DomainException('El monto debe ser mayor a cero.');
        }

        return Money::fromCents($cents);
    }

    private function assertUserAccount(int $userId, int $accountId): Account
    {
        $account = Account::query()
            ->whereKey($accountId)
            ->where('user_id', $userId)
            ->first();

        if ($account === null) {
            throw new DomainException('La cuenta seleccionada no pertenece al usuario.');
        }

        return $account;
    }
}
