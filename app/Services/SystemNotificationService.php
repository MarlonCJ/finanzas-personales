<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\SavingsGoalStatus;
use App\Models\User;
use App\Support\Money;
use Throwable;

class SystemNotificationService
{
    public function __construct(
        private readonly BudgetService $budgetService,
        private readonly PaymentCommitmentService $commitmentService
    ) {}

    /**
     * Genera las notificaciones en tiempo real del sistema para el usuario autenticado.
     *
     * @return list<array{id: string, level: string, title: string, message: string, route: string, action: string, time: string}>
     */
    public function forUser(User $user): array
    {
        $items = [];

        try {
            $now = now();

            // 0. Procesar pagos automáticos de compromisos vencidos o con fecha de hoy
            try {
                $this->commitmentService->processDueAutomaticCommitments($user);
            } catch (Throwable) {
                // No interrumpir el layout si falla un pago automático
            }

            // 0.1 Notificaciones de pagos automáticos ejecutados recientemente (últimos 7 días)
            $recentAutoLogs = $user->paymentCommitmentLogs()
                ->with(['commitment:id,title', 'account:id,name'])
                ->where('status', 'paid')
                ->where('paid_at', '>=', $now->copy()->subDays(7))
                ->latest('paid_at')
                ->limit(3)
                ->get();

            foreach ($recentAutoLogs as $log) {
                $title = $log->commitment?->title ?? 'Compromiso de pago';
                $accName = $log->account?->name ?? 'cuenta configurada';
                $amountFmt = Money::format((string) $log->amount, $log->currency ?: 'COP');
                $afterFmt = $log->account_balance_after !== null
                    ? ' Saldo restante: '.Money::format((string) $log->account_balance_after, $log->currency ?: 'COP').'.'
                    : '';
                $isAuto = $log->execution_mode === 'automatic';

                $items[] = [
                    'id' => 'commitment-log-'.$log->id,
                    'level' => 'success',
                    'title' => $isAuto ? "Pago automático ejecutado: {$title}" : "Pago realizado: {$title}",
                    'message' => "Fynanzia descontó {$amountFmt} de «{$accName}».{$afterFmt}",
                    'route' => route('commitments.index'),
                    'action' => 'Ver trazabilidad',
                    'time' => $log->paid_at->format('d/m H:i'),
                ];
            }

            // 0.2 Recordatorios de compromisos próximos a vencer o vencidos
            $activeCommitments = $user->paymentCommitments()
                ->with('account:id,name')
                ->active()
                ->orderBy('next_due_date')
                ->limit(10)
                ->get();

            foreach ($activeCommitments as $commitment) {
                if (! $commitment->isOverdue() && ! $commitment->isDueSoon()) {
                    continue;
                }
                $amountFmt = Money::format((string) $commitment->amount, $commitment->currency ?: 'COP');
                $accName = $commitment->account?->name ?? 'cuenta configurada';
                $modeNote = $commitment->auto_pay ? 'Pago automático activo' : 'Pago manual';

                $items[] = [
                    'id' => 'commitment-due-'.$commitment->id.'-'.$commitment->next_due_date->toDateString(),
                    'level' => $commitment->isOverdue() ? 'danger' : 'warning',
                    'title' => $commitment->isOverdue()
                        ? "Compromiso vencido: {$commitment->title}"
                        : "Recordatorio de pago: {$commitment->title}",
                    'message' => "{$amountFmt} vence el {$commitment->next_due_date->format('d/m/Y')} · {$modeNote} desde «{$accName}».",
                    'route' => route('commitments.index'),
                    'action' => 'Gestionar pago',
                    'time' => $commitment->next_due_date->format('d/m'),
                ];
            }

            // 1. Alertas de presupuestos del mes actual
            $budgetSummary = $this->budgetService->getMonthlyProgress($user, (int) $now->year, (int) $now->month);
            $exceeded = (int) ($budgetSummary['exceededCount'] ?? 0);
            $warning = (int) ($budgetSummary['warningCount'] ?? 0);

            if ($exceeded > 0) {
                $items[] = [
                    'id' => 'budget-exceeded-'.$now->format('Y-m').'-'.$exceeded,
                    'level' => 'danger',
                    'title' => 'Presupuesto excedido',
                    'message' => "Superaste el límite en {$exceeded} presupuesto(s) este mes.",
                    'route' => route('budgets.index'),
                    'action' => 'Ver presupuestos',
                    'time' => 'Este mes',
                ];
            } elseif ($warning > 0) {
                $items[] = [
                    'id' => 'budget-warning-'.$now->format('Y-m').'-'.$warning,
                    'level' => 'warning',
                    'title' => 'Presupuesto cerca del límite',
                    'message' => "Tienes {$warning} presupuesto(s) por encima del umbral de alerta.",
                    'route' => route('budgets.index'),
                    'action' => 'Revisar',
                    'time' => 'Este mes',
                ];
            }

            // 2. Pagos recurrentes próximos (próximos 5 días)
            $upcomingRecurring = $user->recurringTransactions()
                ->active()
                ->whereDate('next_run_date', '<=', $now->copy()->addDays(5)->toDateString())
                ->orderBy('next_run_date')
                ->limit(3)
                ->get(['id', 'description', 'amount', 'currency', 'next_run_date']);

            foreach ($upcomingRecurring as $rec) {
                $items[] = [
                    'id' => 'recurring-'.$rec->id.'-'.$rec->next_run_date->toDateString(),
                    'level' => 'warning',
                    'title' => 'Pago recurrente próximo',
                    'message' => "{$rec->description} (".Money::format((string) $rec->amount, $rec->currency ?: 'COP').') vence el '.$rec->next_run_date->format('d/m/Y').'.',
                    'route' => route('recurring.index'),
                    'action' => 'Ir a recurrentes',
                    'time' => $rec->next_run_date->format('d/m'),
                ];
            }

            // 3. Estado de copias de seguridad
            $setting = $user->effectiveSetting();
            $lastBackup = $setting->last_local_backup_at;
            if ($lastBackup === null || $lastBackup->lt($now->copy()->subDays(7))) {
                $items[] = [
                    'id' => 'backup-reminder-'.$now->format('Y-W'),
                    'level' => 'info',
                    'title' => 'Copia de seguridad recomendada',
                    'message' => $lastBackup === null
                        ? 'Aún no has guardado una copia de seguridad local de tus finanzas.'
                        : 'Tu última copia de seguridad fue hace más de 7 días.',
                    'route' => route('integrations.index'),
                    'action' => 'Guardar copia',
                    'time' => 'Seguridad',
                ];
            }

            // 4. Metas de ahorro cerca de completarse (>= 80%)
            $goals = $user->savingsGoals()
                ->where('status', SavingsGoalStatus::Active->value)
                ->get(['id', 'name', 'target_amount', 'current_amount']);

            foreach ($goals as $goal) {
                $target = max(1, Money::toCents((string) $goal->target_amount));
                $current = Money::toCents((string) $goal->current_amount);
                $pct = (int) round(($current / $target) * 100);
                if ($pct >= 80) {
                    $items[] = [
                        'id' => 'goal-near-'.$goal->id.'-'.$pct,
                        'level' => 'success',
                        'title' => "¡Meta «{$goal->name}» al {$pct}%!",
                        'message' => 'Estás muy cerca de completar tu objetivo de ahorro.',
                        'route' => route('goals.index'),
                        'action' => 'Ver meta',
                        'time' => 'Meta',
                    ];
                }
            }
        } catch (Throwable) {
            // Nunca interrumpir la carga del layout por una notificación
        }

        if ($items === []) {
            $items[] = [
                'id' => 'system-ok-v'.config('fynanzia.version', '1.2.0'),
                'level' => 'success',
                'title' => 'Fynanzia está al día',
                'message' => 'No tienes alertas pendientes. Tus copias y finanzas están en orden.',
                'route' => route('analytics.index'),
                'action' => 'Ver gráficos',
                'time' => 'Ahora',
            ];
        }

        return array_slice($items, 0, 8);
    }
}
