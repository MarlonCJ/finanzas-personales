<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\RecurrenceFrequency;
use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\Category;
use App\Models\RecurringTransaction;
use App\Models\Transaction;
use App\Models\User;
use App\Support\Money;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Support\Facades\DB;

class RecurringTransactionService
{
    public function __construct(
        private readonly TransactionService $transactionService
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(User $user, array $data): RecurringTransaction
    {
        return DB::transaction(function () use ($user, $data): RecurringTransaction {
            $type = $this->resolveType($data['type']);
            $frequency = $this->resolveFrequency($data['frequency']);
            $amount = $this->normalizePositiveAmount((string) $data['amount']);

            $accountId = (int) $data['account_id'];
            $destinationAccountId = $type === TransactionType::Transfer
                ? (isset($data['destination_account_id']) && $data['destination_account_id'] !== '' ? (int) $data['destination_account_id'] : null)
                : null;
            $categoryId = $type === TransactionType::Transfer
                ? null
                : (isset($data['category_id']) && $data['category_id'] !== '' ? (int) $data['category_id'] : null);

            $sourceAccount = $this->assertOwnershipAndConstraints($user->id, $type, $accountId, $destinationAccountId, $categoryId);

            $startDate = (string) $data['start_date'];
            $nextRunDate = (string) ($data['next_run_date'] ?? $startDate);

            return RecurringTransaction::create([
                'user_id' => $user->id,
                'type' => $type,
                'account_id' => $accountId,
                'destination_account_id' => $destinationAccountId,
                'category_id' => $categoryId,
                'amount' => $amount,
                'currency' => $sourceAccount->currency,
                'description' => trim((string) $data['description']),
                'notes' => isset($data['notes']) && trim((string) $data['notes']) !== ''
                    ? trim((string) $data['notes'])
                    : null,
                'frequency' => $frequency,
                'start_date' => $startDate,
                'next_run_date' => $nextRunDate,
                'end_date' => isset($data['end_date']) && $data['end_date'] !== '' ? (string) $data['end_date'] : null,
                'auto_create' => (bool) ($data['auto_create'] ?? true),
                'is_active' => (bool) ($data['is_active'] ?? true),
            ]);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(RecurringTransaction $recurring, array $data): RecurringTransaction
    {
        return DB::transaction(function () use ($recurring, $data): RecurringTransaction {
            /** @var RecurringTransaction $locked */
            $locked = RecurringTransaction::query()
                ->whereKey($recurring->id)
                ->lockForUpdate()
                ->firstOrFail();

            $type = $this->resolveType($data['type'] ?? $locked->type);
            $frequency = $this->resolveFrequency($data['frequency'] ?? $locked->frequency);
            $amount = $this->normalizePositiveAmount((string) ($data['amount'] ?? $locked->amount));

            $accountId = (int) ($data['account_id'] ?? $locked->account_id);
            $destinationAccountId = $type === TransactionType::Transfer
                ? (isset($data['destination_account_id']) && $data['destination_account_id'] !== '' ? (int) $data['destination_account_id'] : null)
                : null;
            $categoryId = $type === TransactionType::Transfer
                ? null
                : (isset($data['category_id']) && $data['category_id'] !== '' ? (int) $data['category_id'] : null);

            $sourceAccount = $this->assertOwnershipAndConstraints($locked->user_id, $type, $accountId, $destinationAccountId, $categoryId);

            $locked->update([
                'type' => $type,
                'account_id' => $accountId,
                'destination_account_id' => $destinationAccountId,
                'category_id' => $categoryId,
                'amount' => $amount,
                'currency' => $sourceAccount->currency,
                'description' => trim((string) ($data['description'] ?? $locked->description)),
                'notes' => array_key_exists('notes', $data)
                    ? (trim((string) ($data['notes'] ?? '')) !== '' ? trim((string) $data['notes']) : null)
                    : $locked->notes,
                'frequency' => $frequency,
                'start_date' => (string) ($data['start_date'] ?? $locked->start_date->toDateString()),
                'next_run_date' => (string) ($data['next_run_date'] ?? $locked->next_run_date->toDateString()),
                'end_date' => array_key_exists('end_date', $data)
                    ? ($data['end_date'] !== null && $data['end_date'] !== '' ? (string) $data['end_date'] : null)
                    : $locked->end_date?->toDateString(),
                'auto_create' => array_key_exists('auto_create', $data) ? (bool) $data['auto_create'] : $locked->auto_create,
                'is_active' => array_key_exists('is_active', $data) ? (bool) $data['is_active'] : $locked->is_active,
            ]);

            return $locked->refresh();
        });
    }

    public function toggleActive(RecurringTransaction $recurring): RecurringTransaction
    {
        return DB::transaction(function () use ($recurring): RecurringTransaction {
            /** @var RecurringTransaction $locked */
            $locked = RecurringTransaction::query()
                ->whereKey($recurring->id)
                ->lockForUpdate()
                ->firstOrFail();

            $locked->update(['is_active' => ! $locked->is_active]);

            return $locked->refresh();
        });
    }

    public function delete(RecurringTransaction $recurring): void
    {
        DB::transaction(function () use ($recurring): void {
            RecurringTransaction::query()->whereKey($recurring->id)->lockForUpdate()->delete();
        });
    }

    /**
     * Ejecuta un pago recurrente: crea el movimiento real, actualiza saldos atómicamente y avanza next_run_date.
     */
    public function execute(RecurringTransaction $recurring, ?CarbonImmutable $transactionDate = null): Transaction
    {
        return DB::transaction(function () use ($recurring, $transactionDate): Transaction {
            /** @var RecurringTransaction $locked */
            $locked = RecurringTransaction::query()
                ->whereKey($recurring->id)
                ->with('user')
                ->lockForUpdate()
                ->firstOrFail();

            if (! $locked->is_active) {
                throw new DomainException('No puedes ejecutar un movimiento recurrente pausado.');
            }

            /** @var User $user */
            $user = $locked->user;
            $txDate = $transactionDate ?? CarbonImmutable::today();

            $transaction = $this->transactionService->create($user, [
                'type' => $locked->type->value,
                'account_id' => $locked->account_id,
                'destination_account_id' => $locked->destination_account_id,
                'category_id' => $locked->category_id,
                'amount' => (string) $locked->amount,
                'transaction_date' => $txDate->toDateString(),
                'description' => $locked->description,
                'notes' => $locked->notes,
                'reference' => 'Recurrente #'.$locked->id,
            ]);

            $currentNext = CarbonImmutable::parse($locked->next_run_date->toDateString());
            $newNext = $locked->frequency->advanceDate($currentNext);
            $stillActive = $locked->end_date === null
                || $newNext->lte(CarbonImmutable::parse($locked->end_date->toDateString()));

            $locked->update([
                'last_run_at' => now(),
                'next_run_date' => $newNext->toDateString(),
                'is_active' => $stillActive,
            ]);

            return $transaction;
        });
    }

    /**
     * Procesa todos los recurrentes activos con auto_create=true cuya next_run_date <= fecha de corte.
     */
    public function processDue(?CarbonImmutable $asOfDate = null): int
    {
        $cutoff = ($asOfDate ?? CarbonImmutable::today())->toDateString();

        $dueItems = RecurringTransaction::query()
            ->active()
            ->where('auto_create', true)
            ->whereDate('next_run_date', '<=', $cutoff)
            ->orderBy('next_run_date')
            ->get();

        $processed = 0;

        foreach ($dueItems as $item) {
            $runDate = CarbonImmutable::parse($item->next_run_date->toDateString());
            $this->execute($item, $runDate);
            $processed++;
        }

        return $processed;
    }

    private function resolveType(TransactionType|string $type): TransactionType
    {
        return $type instanceof TransactionType ? $type : TransactionType::from($type);
    }

    private function resolveFrequency(RecurrenceFrequency|string $frequency): RecurrenceFrequency
    {
        return $frequency instanceof RecurrenceFrequency ? $frequency : RecurrenceFrequency::from($frequency);
    }

    private function normalizePositiveAmount(string $amount): string
    {
        $cents = Money::toCents($amount);

        if ($cents <= 0) {
            throw new DomainException('El monto debe ser mayor a cero.');
        }

        return Money::fromCents($cents);
    }

    private function assertOwnershipAndConstraints(
        int $userId,
        TransactionType $type,
        int $accountId,
        ?int $destinationAccountId,
        ?int $categoryId
    ): Account {
        $sourceAccount = Account::query()
            ->whereKey($accountId)
            ->where('user_id', $userId)
            ->first();

        if ($sourceAccount === null) {
            throw new DomainException('La cuenta seleccionada no pertenece al usuario.');
        }

        if ($type === TransactionType::Transfer) {
            if ($destinationAccountId === null || $destinationAccountId === $accountId) {
                throw new DomainException('Selecciona una cuenta de destino distinta a la cuenta origen.');
            }

            $destExists = Account::query()
                ->whereKey($destinationAccountId)
                ->where('user_id', $userId)
                ->exists();

            if (! $destExists) {
                throw new DomainException('La cuenta de destino no pertenece al usuario.');
            }

            return $sourceAccount;
        }

        if ($categoryId === null) {
            throw new DomainException('Debes seleccionar una categoría.');
        }

        $category = Category::query()
            ->whereKey($categoryId)
            ->where('user_id', $userId)
            ->first();

        if ($category === null || $category->type !== $type->categoryType()) {
            throw new DomainException('La categoría seleccionada no es válida para este tipo de movimiento.');
        }

        return $sourceAccount;
    }
}
