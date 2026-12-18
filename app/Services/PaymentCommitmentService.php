<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\CategoryType;
use App\Enums\CommitmentScheduleType;
use App\Enums\CommitmentStatus;
use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\Category;
use App\Models\PaymentCommitment;
use App\Models\PaymentCommitmentLog;
use App\Models\User;
use App\Support\Money;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Support\Facades\DB;

class PaymentCommitmentService
{
    public function __construct(
        private readonly TransactionService $transactionService
    ) {}

    /**
     * Crea un nuevo recordatorio de pago / compromiso.
     *
     * @param  array<string, mixed>  $data
     * @return array{commitment: PaymentCommitment, auto_executed: int}
     */
    public function create(User $user, array $data): array
    {
        $account = $this->resolveUserAccount($user, (int) $data['account_id']);
        $categoryId = $this->resolveOptionalExpenseCategory($user, $data['category_id'] ?? null);
        $scheduleType = CommitmentScheduleType::from((string) $data['schedule_type']);
        $customInterval = $scheduleType === CommitmentScheduleType::CustomDays
            ? max(1, (int) ($data['custom_interval_days'] ?? 30))
            : null;

        $commitment = PaymentCommitment::create([
            'user_id' => $user->id,
            'account_id' => $account->id,
            'category_id' => $categoryId,
            'title' => trim((string) $data['title']),
            'creditor' => isset($data['creditor']) && trim((string) $data['creditor']) !== ''
                ? trim((string) $data['creditor'])
                : null,
            'amount' => Money::fromCents(Money::toCents((string) $data['amount'])),
            'currency' => $account->currency,
            'schedule_type' => $scheduleType,
            'custom_interval_days' => $customInterval,
            'next_due_date' => (string) $data['next_due_date'],
            'end_date' => isset($data['end_date']) && trim((string) $data['end_date']) !== ''
                ? (string) $data['end_date']
                : null,
            'remind_days_before' => max(0, min(60, (int) ($data['remind_days_before'] ?? 3))),
            'auto_pay' => (bool) ($data['auto_pay'] ?? false),
            'status' => CommitmentStatus::Active,
            'notes' => isset($data['notes']) && trim((string) $data['notes']) !== ''
                ? trim((string) $data['notes'])
                : null,
        ]);

        $autoExecuted = 0;
        if ($commitment->auto_pay && $commitment->next_due_date->startOfDay()->lte(now()->startOfDay())) {
            $autoExecuted = $this->processSingleAutomaticCommitment($commitment);
        }

        return [
            'commitment' => $commitment->fresh(['account', 'category']) ?? $commitment,
            'auto_executed' => $autoExecuted,
        ];
    }

    /**
     * Actualiza un compromiso existente.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(PaymentCommitment $commitment, array $data): PaymentCommitment
    {
        /** @var User $user */
        $user = $commitment->user;
        $account = $this->resolveUserAccount($user, (int) $data['account_id']);
        $categoryId = $this->resolveOptionalExpenseCategory($user, $data['category_id'] ?? null);
        $scheduleType = CommitmentScheduleType::from((string) $data['schedule_type']);
        $customInterval = $scheduleType === CommitmentScheduleType::CustomDays
            ? max(1, (int) ($data['custom_interval_days'] ?? 30))
            : null;

        $commitment->update([
            'account_id' => $account->id,
            'category_id' => $categoryId,
            'title' => trim((string) $data['title']),
            'creditor' => isset($data['creditor']) && trim((string) $data['creditor']) !== ''
                ? trim((string) $data['creditor'])
                : null,
            'amount' => Money::fromCents(Money::toCents((string) $data['amount'])),
            'currency' => $account->currency,
            'schedule_type' => $scheduleType,
            'custom_interval_days' => $customInterval,
            'next_due_date' => (string) $data['next_due_date'],
            'end_date' => isset($data['end_date']) && trim((string) $data['end_date']) !== ''
                ? (string) $data['end_date']
                : null,
            'remind_days_before' => max(0, min(60, (int) ($data['remind_days_before'] ?? 3))),
            'auto_pay' => (bool) ($data['auto_pay'] ?? false),
            'notes' => isset($data['notes']) && trim((string) $data['notes']) !== ''
                ? trim((string) $data['notes'])
                : null,
        ]);

        return $commitment->fresh(['account', 'category']) ?? $commitment;
    }

    /**
     * Ejecuta el pago de un compromiso (manual o automático), descuenta de la cuenta estipulada
     * y registra la trazabilidad completa.
     */
    public function executePayment(
        PaymentCommitment $commitment,
        string $mode = 'manual',
        ?string $customNotes = null
    ): PaymentCommitmentLog {
        return DB::transaction(function () use ($commitment, $mode, $customNotes): PaymentCommitmentLog {
            /** @var PaymentCommitment $locked */
            $locked = PaymentCommitment::query()
                ->with(['user', 'account'])
                ->whereKey($commitment->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status === CommitmentStatus::Completed) {
                throw new DomainException('Este compromiso ya se encuentra completado.');
            }

            /** @var Account|null $account */
            $account = Account::query()
                ->where('user_id', $locked->user_id)
                ->whereKey($locked->account_id)
                ->lockForUpdate()
                ->first();

            if ($account === null) {
                throw new DomainException('La cuenta configurada para este compromiso ya no existe.');
            }

            $balanceBefore = (string) $account->current_balance;
            $scheduledFor = CarbonImmutable::parse($locked->next_due_date->toDateString());
            $modeLabel = $mode === 'automatic' ? 'Pago automático' : 'Pago manual';
            $creditorSuffix = $locked->creditor ? " ({$locked->creditor})" : '';
            $txDescription = "{$locked->title}{$creditorSuffix}";
            $txNotes = trim(($customNotes ? $customNotes.' · ' : '')."{$modeLabel} de compromiso programado para {$scheduledFor->format('d/m/Y')}");

            /** @var User $user */
            $user = $locked->user;

            $effectiveCategoryId = $this->resolveOrCreateFallbackExpenseCategory($user, $locked->category_id);

            $transaction = $this->transactionService->create($user, [
                'type' => TransactionType::Expense->value,
                'account_id' => $account->id,
                'category_id' => $effectiveCategoryId,
                'amount' => (string) $locked->amount,
                'transaction_date' => now()->toDateString(),
                'description' => $txDescription,
                'notes' => $txNotes,
                'reference' => 'COMP-'.$locked->id.'-'.$scheduledFor->format('Ymd'),
            ]);

            $account->refresh();
            $balanceAfter = (string) $account->current_balance;

            $log = PaymentCommitmentLog::create([
                'payment_commitment_id' => $locked->id,
                'user_id' => $locked->user_id,
                'account_id' => $account->id,
                'transaction_id' => $transaction->id,
                'amount' => $locked->amount,
                'currency' => $account->currency,
                'scheduled_for' => $scheduledFor->toDateString(),
                'paid_at' => now(),
                'execution_mode' => $mode === 'automatic' ? 'automatic' : 'manual',
                'status' => 'paid',
                'account_balance_before' => $balanceBefore,
                'account_balance_after' => $balanceAfter,
                'notes' => $customNotes ?? ($mode === 'automatic'
                    ? 'Descontado automáticamente por Fynanzia según fecha configurada.'
                    : 'Pago registrado manualmente desde Compromisos.'),
            ]);

            $nextDate = $locked->schedule_type->nextDate($scheduledFor, $locked->custom_interval_days);
            $endDate = $locked->end_date ? CarbonImmutable::parse($locked->end_date->toDateString()) : null;

            if ($nextDate === null || ($endDate !== null && $nextDate->gt($endDate))) {
                $locked->status = CommitmentStatus::Completed;
            } else {
                $locked->next_due_date = $nextDate;
            }

            $locked->last_paid_at = now();
            $locked->save();

            return $log;
        });
    }

    /**
     * Procesa todos los compromisos automáticos vencidos o con fecha de hoy para un usuario.
     */
    public function processDueAutomaticCommitments(User $user): int
    {
        $today = now()->toDateString();

        $dueCommitments = PaymentCommitment::query()
            ->where('user_id', $user->id)
            ->where('status', CommitmentStatus::Active->value)
            ->where('auto_pay', true)
            ->whereDate('next_due_date', '<=', $today)
            ->orderBy('next_due_date')
            ->get();

        $totalExecuted = 0;
        foreach ($dueCommitments as $commitment) {
            $totalExecuted += $this->processSingleAutomaticCommitment($commitment);
        }

        return $totalExecuted;
    }

    /**
     * Procesa todos los compromisos automáticos vencidos para todos los usuarios (usado por comando Artisan).
     */
    public function processAllUsersDueCommitments(): int
    {
        $userIds = PaymentCommitment::query()
            ->where('status', CommitmentStatus::Active->value)
            ->where('auto_pay', true)
            ->whereDate('next_due_date', '<=', now()->toDateString())
            ->distinct()
            ->pluck('user_id');

        $total = 0;
        foreach ($userIds as $userId) {
            $user = User::find($userId);
            if ($user !== null) {
                $total += $this->processDueAutomaticCommitments($user);
            }
        }

        return $total;
    }

    public function toggleStatus(PaymentCommitment $commitment): PaymentCommitment
    {
        if ($commitment->status === CommitmentStatus::Completed) {
            throw new DomainException('No se puede cambiar el estado de un compromiso ya completado.');
        }

        $commitment->status = $commitment->status === CommitmentStatus::Active
            ? CommitmentStatus::Paused
            : CommitmentStatus::Active;
        $commitment->save();

        return $commitment;
    }

    public function toggleAutoPay(PaymentCommitment $commitment): PaymentCommitment
    {
        $commitment->auto_pay = ! $commitment->auto_pay;
        $commitment->save();

        return $commitment;
    }

    /**
     * Resumen e indicadores del módulo de compromisos para la vista principal.
     *
     * @return array<string, mixed>
     */
    public function summaryForUser(User $user): array
    {
        $commitments = $user->paymentCommitments()
            ->with(['account', 'category'])
            ->withCount('logs')
            ->orderByRaw("CASE status WHEN 'active' THEN 0 WHEN 'paused' THEN 1 ELSE 2 END")
            ->orderBy('next_due_date')
            ->get();

        $activeCommitments = $commitments->filter(
            static fn (PaymentCommitment $c): bool => $c->status === CommitmentStatus::Active
        );

        $activeCount = $activeCommitments->count();
        $autoPayCount = $activeCommitments->where('auto_pay', true)->count();
        $dueSoonOrOverdueCount = $activeCommitments->filter(
            static fn (PaymentCommitment $c): bool => $c->isOverdue() || $c->isDueSoon()
        )->count();

        $totalCommittedCents = $activeCommitments->sum(
            static fn (PaymentCommitment $c): int => Money::toCents((string) $c->amount)
        );

        $monthLogs = $user->paymentCommitmentLogs()
            ->where('status', 'paid')
            ->whereBetween('paid_at', [now()->startOfMonth(), now()->endOfMonth()])
            ->get(['amount', 'execution_mode']);

        $paidThisMonthCents = $monthLogs->sum(
            static fn (PaymentCommitmentLog $log): int => Money::toCents((string) $log->amount)
        );

        $logs = $user->paymentCommitmentLogs()
            ->with(['commitment', 'account', 'transaction'])
            ->latest('paid_at')
            ->limit(40)
            ->get();

        return [
            'commitments' => $commitments,
            'logs' => $logs,
            'stats' => [
                'active_count' => $activeCount,
                'auto_pay_count' => $autoPayCount,
                'due_alerts_count' => $dueSoonOrOverdueCount,
                'total_committed' => Money::fromCents($totalCommittedCents),
                'paid_this_month' => Money::fromCents($paidThisMonthCents),
                'paid_count_this_month' => $monthLogs->count(),
                'auto_paid_count_this_month' => $monthLogs->where('execution_mode', 'automatic')->count(),
            ],
        ];
    }

    private function processSingleAutomaticCommitment(PaymentCommitment $commitment): int
    {
        $executed = 0;
        $today = now()->startOfDay();
        $maxCycles = 12;

        for ($i = 0; $i < $maxCycles; $i++) {
            $commitment->refresh();
            if ($commitment->status !== CommitmentStatus::Active || ! $commitment->auto_pay) {
                break;
            }
            if ($commitment->next_due_date->startOfDay()->gt($today)) {
                break;
            }

            $scheduledDate = $commitment->next_due_date->toDateString();
            $alreadyPaid = PaymentCommitmentLog::query()
                ->where('payment_commitment_id', $commitment->id)
                ->whereDate('scheduled_for', $scheduledDate)
                ->where('status', 'paid')
                ->exists();

            if ($alreadyPaid) {
                $nextDate = $commitment->schedule_type->nextDate(
                    CarbonImmutable::parse($scheduledDate),
                    $commitment->custom_interval_days
                );
                if ($nextDate === null) {
                    $commitment->status = CommitmentStatus::Completed;
                } else {
                    $commitment->next_due_date = $nextDate;
                }
                $commitment->save();

                continue;
            }

            $this->executePayment($commitment, 'automatic');
            $executed++;
        }

        return $executed;
    }

    private function resolveUserAccount(User $user, int $accountId): Account
    {
        $account = Account::query()
            ->where('user_id', $user->id)
            ->whereKey($accountId)
            ->first();

        if ($account === null) {
            throw new DomainException('La cuenta seleccionada no pertenece a tu usuario.');
        }

        return $account;
    }

    private function resolveOptionalExpenseCategory(User $user, mixed $rawCategoryId): ?int
    {
        if ($rawCategoryId === null || $rawCategoryId === '') {
            return null;
        }

        $category = Category::query()
            ->where('user_id', $user->id)
            ->whereKey((int) $rawCategoryId)
            ->first();

        if ($category === null || $category->type !== CategoryType::Expense) {
            throw new DomainException('La categoría seleccionada debe ser una categoría de gasto válida.');
        }

        return $category->id;
    }

    private function resolveOrCreateFallbackExpenseCategory(User $user, ?int $categoryId): int
    {
        if ($categoryId !== null) {
            $exists = Category::query()
                ->where('user_id', $user->id)
                ->where('type', CategoryType::Expense->value)
                ->whereKey($categoryId)
                ->exists();
            if ($exists) {
                return $categoryId;
            }
        }

        $existing = Category::query()
            ->where('user_id', $user->id)
            ->where('type', CategoryType::Expense->value)
            ->orderBy('id')
            ->first();

        if ($existing !== null) {
            return $existing->id;
        }

        $created = Category::create([
            'user_id' => $user->id,
            'name' => 'Compromisos y Pagos',
            'type' => CategoryType::Expense,
            'color' => '#0a2a66',
            'icon' => 'receipt',
        ]);

        return $created->id;
    }
}
