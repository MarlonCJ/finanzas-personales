<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use App\Support\Money;
use DomainException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class TransactionService
{
    /**
     * Crea un movimiento (ingreso, gasto o transferencia) y actualiza saldos atómicamente.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(User $user, array $data): Transaction
    {
        return DB::transaction(function () use ($user, $data): Transaction {
            $type = $this->resolveType($data['type']);
            $amount = $this->normalizePositiveAmount((string) $data['amount']);
            $accountId = (int) $data['account_id'];
            $destinationAccountId = $type === TransactionType::Transfer
                ? (isset($data['destination_account_id']) && $data['destination_account_id'] !== '' ? (int) $data['destination_account_id'] : null)
                : null;
            $categoryId = $type === TransactionType::Transfer
                ? null
                : (isset($data['category_id']) && $data['category_id'] !== '' ? (int) $data['category_id'] : null);

            $this->assertTransferConstraints($type, $accountId, $destinationAccountId);
            $this->assertValidCategoryForUser($user->id, $type, $categoryId);

            $accountIds = $this->sortedUniqueIds([$accountId, $destinationAccountId]);
            $lockedAccounts = $this->lockAccountsForUser($user->id, $accountIds);

            /** @var Account $sourceAccount */
            $sourceAccount = $lockedAccounts->get($accountId);

            $attachmentPath = null;
            if (isset($data['attachment']) && $data['attachment'] instanceof UploadedFile) {
                $attachmentPath = $data['attachment']->store('receipts/'.$user->id, 'local');
            }

            $transaction = Transaction::create([
                'user_id' => $user->id,
                'type' => $type,
                'account_id' => $accountId,
                'destination_account_id' => $destinationAccountId,
                'category_id' => $categoryId,
                'amount' => $amount,
                'currency' => $sourceAccount->currency,
                'exchange_rate' => '1.000000',
                'transaction_date' => (string) $data['transaction_date'],
                'description' => trim((string) $data['description']),
                'notes' => isset($data['notes']) && trim((string) $data['notes']) !== ''
                    ? trim((string) $data['notes'])
                    : null,
                'reference' => isset($data['reference']) && trim((string) $data['reference']) !== ''
                    ? trim((string) $data['reference'])
                    : null,
                'attachment_path' => $attachmentPath,
            ]);

            $this->applyBalanceEffects($lockedAccounts, $type, $accountId, $destinationAccountId, $amount, +1);
            $this->persistAccounts($lockedAccounts);

            return $transaction;
        });
    }

    /**
     * Actualiza un movimiento existente, revirtiendo su impacto anterior y aplicando el nuevo de forma atómica.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(Transaction $transaction, array $data): Transaction
    {
        return DB::transaction(function () use ($transaction, $data): Transaction {
            /** @var Transaction $lockedTx */
            $lockedTx = Transaction::query()
                ->whereKey($transaction->id)
                ->lockForUpdate()
                ->firstOrFail();

            $newType = $this->resolveType($data['type'] ?? $lockedTx->type);
            $newAmount = $this->normalizePositiveAmount((string) ($data['amount'] ?? $lockedTx->amount));
            $newAccountId = (int) ($data['account_id'] ?? $lockedTx->account_id);
            $newDestinationAccountId = $newType === TransactionType::Transfer
                ? (isset($data['destination_account_id']) && $data['destination_account_id'] !== '' ? (int) $data['destination_account_id'] : null)
                : null;
            $newCategoryId = $newType === TransactionType::Transfer
                ? null
                : (isset($data['category_id']) && $data['category_id'] !== '' ? (int) $data['category_id'] : null);

            $this->assertTransferConstraints($newType, $newAccountId, $newDestinationAccountId);
            $this->assertValidCategoryForUser($lockedTx->user_id, $newType, $newCategoryId);

            $accountIds = $this->sortedUniqueIds([
                $lockedTx->account_id,
                $lockedTx->destination_account_id,
                $newAccountId,
                $newDestinationAccountId,
            ]);

            $lockedAccounts = $this->lockAccountsForUser($lockedTx->user_id, $accountIds);

            // 1. Revertir efecto anterior
            $this->applyBalanceEffects(
                $lockedAccounts,
                $lockedTx->type,
                $lockedTx->account_id,
                $lockedTx->destination_account_id,
                (string) $lockedTx->amount,
                -1
            );

            // 2. Aplicar nuevo efecto
            $this->applyBalanceEffects(
                $lockedAccounts,
                $newType,
                $newAccountId,
                $newDestinationAccountId,
                $newAmount,
                +1
            );

            $this->persistAccounts($lockedAccounts);

            /** @var Account $newSourceAccount */
            $newSourceAccount = $lockedAccounts->get($newAccountId);

            $oldAttachmentPath = $lockedTx->attachment_path;
            $newAttachmentPath = $oldAttachmentPath;
            $shouldDeleteOldFile = false;

            if (isset($data['attachment']) && $data['attachment'] instanceof UploadedFile) {
                $newAttachmentPath = $data['attachment']->store('receipts/'.$lockedTx->user_id, 'local');
                $shouldDeleteOldFile = $oldAttachmentPath !== null;
            } elseif (! empty($data['remove_attachment'])) {
                $newAttachmentPath = null;
                $shouldDeleteOldFile = $oldAttachmentPath !== null;
            }

            $lockedTx->update([
                'type' => $newType,
                'account_id' => $newAccountId,
                'destination_account_id' => $newDestinationAccountId,
                'category_id' => $newCategoryId,
                'amount' => $newAmount,
                'currency' => $newSourceAccount->currency,
                'transaction_date' => (string) ($data['transaction_date'] ?? $lockedTx->transaction_date->toDateString()),
                'description' => trim((string) ($data['description'] ?? $lockedTx->description)),
                'notes' => array_key_exists('notes', $data)
                    ? (trim((string) ($data['notes'] ?? '')) !== '' ? trim((string) $data['notes']) : null)
                    : $lockedTx->notes,
                'reference' => array_key_exists('reference', $data)
                    ? (trim((string) ($data['reference'] ?? '')) !== '' ? trim((string) $data['reference']) : null)
                    : $lockedTx->reference,
                'attachment_path' => $newAttachmentPath,
            ]);

            if ($shouldDeleteOldFile && $oldAttachmentPath !== null) {
                Storage::disk('local')->delete($oldAttachmentPath);
            }

            return $lockedTx->refresh();
        });
    }

    /**
     * Elimina un movimiento y revierte su impacto en los saldos atómicamente.
     */
    public function delete(Transaction $transaction): void
    {
        DB::transaction(function () use ($transaction): void {
            /** @var Transaction $lockedTx */
            $lockedTx = Transaction::query()
                ->whereKey($transaction->id)
                ->lockForUpdate()
                ->firstOrFail();

            $accountIds = $this->sortedUniqueIds([
                $lockedTx->account_id,
                $lockedTx->destination_account_id,
            ]);

            $lockedAccounts = $this->lockAccountsForUser($lockedTx->user_id, $accountIds);

            $this->applyBalanceEffects(
                $lockedAccounts,
                $lockedTx->type,
                $lockedTx->account_id,
                $lockedTx->destination_account_id,
                (string) $lockedTx->amount,
                -1
            );

            $attachmentPath = $lockedTx->attachment_path;

            $this->persistAccounts($lockedAccounts);
            $lockedTx->delete();

            if ($attachmentPath !== null) {
                Storage::disk('local')->delete($attachmentPath);
            }
        });
    }

    private function resolveType(TransactionType|string $type): TransactionType
    {
        return $type instanceof TransactionType ? $type : TransactionType::from($type);
    }

    private function normalizePositiveAmount(string $amount): string
    {
        $cents = Money::toCents($amount);

        if ($cents <= 0) {
            throw new DomainException('El monto del movimiento debe ser mayor a cero.');
        }

        return Money::fromCents($cents);
    }

    private function assertTransferConstraints(
        TransactionType $type,
        int $accountId,
        ?int $destinationAccountId
    ): void {
        if ($type !== TransactionType::Transfer) {
            return;
        }

        if ($destinationAccountId === null) {
            throw new DomainException('Debes seleccionar una cuenta de destino para la transferencia.');
        }

        if ($accountId === $destinationAccountId) {
            throw new DomainException('La cuenta origen y destino no pueden ser la misma.');
        }
    }

    private function assertValidCategoryForUser(
        int $userId,
        TransactionType $type,
        ?int $categoryId
    ): void {
        if ($type === TransactionType::Transfer) {
            return;
        }

        if ($categoryId === null) {
            throw new DomainException('Debes seleccionar una categoría para este movimiento.');
        }

        $category = Category::query()
            ->whereKey($categoryId)
            ->where('user_id', $userId)
            ->first();

        if ($category === null) {
            throw new DomainException('La categoría seleccionada no pertenece al usuario.');
        }

        if ($category->type !== $type->categoryType()) {
            throw new DomainException('El tipo de la categoría no coincide con el tipo de movimiento.');
        }
    }

    /**
     * @param  list<int|null>  $ids
     * @return list<int>
     */
    private function sortedUniqueIds(array $ids): array
    {
        $filtered = array_values(array_unique(array_filter($ids, static fn (?int $id): bool => $id !== null)));
        sort($filtered);

        return $filtered;
    }

    /**
     * Bloquea las cuentas en orden ascendente de ID para prevenir deadlocks en MySQL.
     *
     * @param  list<int>  $accountIds
     * @return Collection<int, Account>
     */
    private function lockAccountsForUser(int $userId, array $accountIds): Collection
    {
        /** @var Collection<int, Account> $accounts */
        $accounts = Account::query()
            ->whereIn('id', $accountIds)
            ->where('user_id', $userId)
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        if ($accounts->count() !== count($accountIds)) {
            throw new DomainException('Una o más cuentas seleccionadas no pertenecen al usuario.');
        }

        return $accounts;
    }

    /**
     * Aplica (+1) o revierte (-1) el impacto de un movimiento sobre las cuentas bloqueadas.
     *
     * @param  Collection<int, Account>  $accounts
     */
    private function applyBalanceEffects(
        Collection $accounts,
        TransactionType $type,
        int $accountId,
        ?int $destinationAccountId,
        string $amount,
        int $direction
    ): void {
        /** @var Account $source */
        $source = $accounts->get($accountId);

        if ($type === TransactionType::Income) {
            $source->current_balance = $direction === 1
                ? Money::add((string) $source->current_balance, $amount)
                : Money::subtract((string) $source->current_balance, $amount);

            return;
        }

        if ($type === TransactionType::Expense) {
            $source->current_balance = $direction === 1
                ? Money::subtract((string) $source->current_balance, $amount)
                : Money::add((string) $source->current_balance, $amount);

            return;
        }

        // Transfer: resta en origen, suma en destino (y lo inverso al revertir)
        /** @var Account $destination */
        $destination = $accounts->get((int) $destinationAccountId);

        if ($direction === 1) {
            $source->current_balance = Money::subtract((string) $source->current_balance, $amount);
            $destination->current_balance = Money::add((string) $destination->current_balance, $amount);
        } else {
            $source->current_balance = Money::add((string) $source->current_balance, $amount);
            $destination->current_balance = Money::subtract((string) $destination->current_balance, $amount);
        }
    }

    /**
     * @param  Collection<int, Account>  $accounts
     */
    private function persistAccounts(Collection $accounts): void
    {
        foreach ($accounts as $account) {
            if ($account->isDirty('current_balance')) {
                $account->save();
            }
        }
    }
}
