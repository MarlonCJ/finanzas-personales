<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\AccentColor;
use App\Enums\AccountType;
use App\Enums\CategoryType;
use App\Enums\PlannedEventType;
use App\Enums\RecurrenceFrequency;
use App\Enums\SavingsGoalStatus;
use App\Enums\TransactionType;
use App\Enums\UiDensity;
use App\Enums\UiTheme;
use App\Models\Account;
use App\Models\Budget;
use App\Models\Category;
use App\Models\PlannedExpenseEvent;
use App\Models\RecurringTransaction;
use App\Models\SavingsGoal;
use App\Models\Transaction;
use App\Models\User;
use App\Models\UserSetting;
use DomainException;
use Illuminate\Support\Facades\DB;

class FullBackupService
{
    public const SCHEMA_VERSION = 1;

    /**
     * Genera un respaldo portátil completo en JSON con checksum SHA-256.
     *
     * @return array{
     *     fileName: string,
     *     json: string,
     *     sizeBytes: int,
     *     transactionsCount: int
     * }
     */
    public function exportToJson(User $user): array
    {
        $setting = $user->effectiveSetting();

        $accounts = $user->accounts()->orderBy('id')->get();
        $categories = $user->categories()->orderByRaw('CASE WHEN parent_id IS NULL THEN 0 ELSE 1 END')->orderBy('id')->get();
        $transactions = $user->transactions()->orderBy('id')->get();
        $budgets = $user->budgets()->orderBy('id')->get();
        $recurring = $user->recurringTransactions()->orderBy('id')->get();
        $goals = $user->savingsGoals()->orderBy('id')->get();
        $events = $user->plannedExpenseEvents()->orderBy('id')->get();

        $data = [
            'default_currency' => $user->default_currency ?: 'COP',
            'settings' => [
                'theme' => $setting->theme->value,
                'accent_color' => $setting->accent_color->value,
                'density' => $setting->density->value,
                'sidebar_collapsed' => $setting->sidebar_collapsed,
                'hide_balances' => $setting->hide_balances,
                'show_decimals' => $setting->show_decimals,
                'default_landing_route' => $setting->default_landing_route,
            ],
            'accounts' => $accounts->map(static fn (Account $a): array => [
                'backup_key' => $a->id,
                'name' => $a->name,
                'type' => $a->type->value,
                'currency' => $a->currency,
                'initial_balance' => (string) $a->initial_balance,
                'current_balance' => (string) $a->current_balance,
                'credit_limit' => $a->credit_limit !== null ? (string) $a->credit_limit : null,
                'billing_day' => $a->billing_day,
                'payment_due_day' => $a->payment_due_day,
                'color' => $a->color,
                'icon' => $a->icon,
                'is_active' => $a->is_active,
                'notes' => $a->notes,
            ])->values()->all(),
            'categories' => $categories->map(static fn (Category $c): array => [
                'backup_key' => $c->id,
                'parent_backup_key' => $c->parent_id,
                'name' => $c->name,
                'type' => $c->type->value,
                'color' => $c->color,
                'icon' => $c->icon,
                'is_active' => $c->is_active,
            ])->values()->all(),
            'transactions' => $transactions->map(static fn (Transaction $t): array => [
                'type' => $t->type->value,
                'account_backup_key' => $t->account_id,
                'destination_account_backup_key' => $t->destination_account_id,
                'category_backup_key' => $t->category_id,
                'amount' => (string) $t->amount,
                'currency' => $t->currency,
                'exchange_rate' => (string) $t->exchange_rate,
                'transaction_date' => $t->transaction_date->toDateString(),
                'description' => $t->description,
                'notes' => $t->notes,
                'reference' => $t->reference,
            ])->values()->all(),
            'budgets' => $budgets->map(static fn (Budget $b): array => [
                'category_backup_key' => $b->category_id,
                'year' => $b->year,
                'month' => $b->month,
                'amount' => (string) $b->amount,
                'currency' => $b->currency,
                'alert_threshold' => $b->alert_threshold,
                'notes' => $b->notes,
            ])->values()->all(),
            'recurring_transactions' => $recurring->map(static fn (RecurringTransaction $r): array => [
                'type' => $r->type->value,
                'account_backup_key' => $r->account_id,
                'destination_account_backup_key' => $r->destination_account_id,
                'category_backup_key' => $r->category_id,
                'amount' => (string) $r->amount,
                'currency' => $r->currency,
                'description' => $r->description,
                'notes' => $r->notes,
                'frequency' => $r->frequency->value,
                'start_date' => $r->start_date->toDateString(),
                'next_run_date' => $r->next_run_date->toDateString(),
                'end_date' => $r->end_date?->toDateString(),
                'auto_create' => $r->auto_create,
                'is_active' => $r->is_active,
            ])->values()->all(),
            'savings_goals' => $goals->map(static fn (SavingsGoal $g): array => [
                'account_backup_key' => $g->account_id,
                'name' => $g->name,
                'target_amount' => (string) $g->target_amount,
                'current_amount' => (string) $g->current_amount,
                'currency' => $g->currency,
                'target_date' => $g->target_date?->toDateString(),
                'status' => $g->status->value,
                'color' => $g->color,
                'notes' => $g->notes,
            ])->values()->all(),
            'planned_expense_events' => $events->map(static fn (PlannedExpenseEvent $e): array => [
                'category_backup_key' => $e->category_id,
                'account_backup_key' => $e->account_id,
                'title' => $e->title,
                'event_type' => $e->event_type->value,
                'estimated_amount' => (string) $e->estimated_amount,
                'currency' => $e->currency,
                'event_date' => $e->event_date->toDateString(),
                'reminder_days_before' => $e->reminder_days_before,
                'notes' => $e->notes,
            ])->values()->all(),
        ];

        $dataJson = json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        $payload = [
            'schema_version' => self::SCHEMA_VERSION,
            'app' => 'Finanzas Personales',
            'exported_at' => now()->toIso8601String(),
            'checksum' => hash('sha256', $dataJson),
            'data' => $data,
        ];

        $json = json_encode($payload, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        $fileName = 'Backup_Estado_Finanzas_'.now()->format('Y-m-d_His').'.json';

        return [
            'fileName' => $fileName,
            'json' => $json,
            'sizeBytes' => strlen($json),
            'transactionsCount' => $transactions->count(),
        ];
    }

    /**
     * Valida integridad (SHA-256) y restaura atómicamente todo el estado del usuario.
     *
     * @return array<string, int>
     */
    public function restoreFromJson(User $user, string $rawJson): array
    {
        try {
            $payload = json_decode($rawJson, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw new DomainException('El archivo no es un JSON válido.');
        }

        if (! is_array($payload) || ($payload['schema_version'] ?? null) !== self::SCHEMA_VERSION || ! is_array($payload['data'] ?? null)) {
            throw new DomainException('El archivo no corresponde a una copia de seguridad compatible (versión 1).');
        }

        $expectedChecksum = (string) ($payload['checksum'] ?? '');
        $actualChecksum = hash('sha256', json_encode($payload['data'], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));

        if ($expectedChecksum === '' || ! hash_equals($expectedChecksum, $actualChecksum)) {
            throw new DomainException('La verificación de integridad (SHA-256) falló: el archivo está dañado o fue alterado.');
        }

        /** @var array<string, mixed> $data */
        $data = $payload['data'];

        return DB::transaction(function () use ($user, $data): array {
            // 1. Limpiar datos actuales del usuario en orden seguro de llaves foráneas
            $user->transactions()->delete();
            $user->recurringTransactions()->delete();
            $user->budgets()->delete();
            $user->plannedExpenseEvents()->delete();
            $user->savingsGoals()->delete();
            $user->categories()->whereNotNull('parent_id')->delete();
            $user->categories()->delete();
            $user->accounts()->delete();

            // 2. Moneda base y configuración de interfaz
            if (! empty($data['default_currency']) && in_array($data['default_currency'], ['COP', 'USD', 'EUR'], true)) {
                $user->update(['default_currency' => $data['default_currency']]);
            }

            if (is_array($data['settings'] ?? null)) {
                $s = $data['settings'];
                $allowedRoutes = array_keys(UserSetting::landingRouteOptions());
                $landing = in_array($s['default_landing_route'] ?? '', $allowedRoutes, true)
                    ? (string) $s['default_landing_route']
                    : 'dashboard';

                UserSetting::updateOrCreate(
                    ['user_id' => $user->id],
                    [
                        'theme' => UiTheme::tryFrom((string) ($s['theme'] ?? 'light')) ?? UiTheme::Light,
                        'accent_color' => AccentColor::tryFrom((string) ($s['accent_color'] ?? 'teal')) ?? AccentColor::Teal,
                        'density' => UiDensity::tryFrom((string) ($s['density'] ?? 'comfortable')) ?? UiDensity::Comfortable,
                        'sidebar_collapsed' => (bool) ($s['sidebar_collapsed'] ?? false),
                        'hide_balances' => (bool) ($s['hide_balances'] ?? false),
                        'show_decimals' => (bool) ($s['show_decimals'] ?? false),
                        'default_landing_route' => $landing,
                    ]
                );
            }

            // 3. Cuentas
            /** @var array<int, int> $accountMap */
            $accountMap = [];
            foreach ($data['accounts'] ?? [] as $row) {
                $created = Account::create([
                    'user_id' => $user->id,
                    'name' => (string) $row['name'],
                    'type' => AccountType::from((string) $row['type']),
                    'currency' => (string) ($row['currency'] ?? 'COP'),
                    'initial_balance' => (string) ($row['initial_balance'] ?? '0.00'),
                    'current_balance' => (string) ($row['current_balance'] ?? '0.00'),
                    'credit_limit' => $row['credit_limit'] ?? null,
                    'billing_day' => $row['billing_day'] ?? null,
                    'payment_due_day' => $row['payment_due_day'] ?? null,
                    'color' => (string) ($row['color'] ?? '#0f766e'),
                    'icon' => (string) ($row['icon'] ?? 'wallet'),
                    'is_active' => (bool) ($row['is_active'] ?? true),
                    'notes' => $row['notes'] ?? null,
                ]);
                $accountMap[(int) $row['backup_key']] = $created->id;
            }

            // 4. Categorías (padres primero, luego subcategorías)
            /** @var array<int, int> $categoryMap */
            $categoryMap = [];
            $rawCategories = is_array($data['categories'] ?? null) ? $data['categories'] : [];

            foreach ($rawCategories as $row) {
                if (($row['parent_backup_key'] ?? null) !== null) {
                    continue;
                }
                $created = Category::create([
                    'user_id' => $user->id,
                    'parent_id' => null,
                    'name' => (string) $row['name'],
                    'type' => CategoryType::from((string) $row['type']),
                    'color' => (string) ($row['color'] ?? '#64748b'),
                    'icon' => (string) ($row['icon'] ?? 'tag'),
                    'is_active' => (bool) ($row['is_active'] ?? true),
                ]);
                $categoryMap[(int) $row['backup_key']] = $created->id;
            }

            foreach ($rawCategories as $row) {
                if (($row['parent_backup_key'] ?? null) === null) {
                    continue;
                }
                $parentId = $categoryMap[(int) $row['parent_backup_key']] ?? null;
                $created = Category::create([
                    'user_id' => $user->id,
                    'parent_id' => $parentId,
                    'name' => (string) $row['name'],
                    'type' => CategoryType::from((string) $row['type']),
                    'color' => (string) ($row['color'] ?? '#64748b'),
                    'icon' => (string) ($row['icon'] ?? 'tag'),
                    'is_active' => (bool) ($row['is_active'] ?? true),
                ]);
                $categoryMap[(int) $row['backup_key']] = $created->id;
            }

            // 5. Movimientos
            $txCount = 0;
            foreach ($data['transactions'] ?? [] as $row) {
                $accountId = $accountMap[(int) $row['account_backup_key']] ?? null;
                if ($accountId === null) {
                    continue;
                }
                $destId = isset($row['destination_account_backup_key']) && $row['destination_account_backup_key'] !== null
                    ? ($accountMap[(int) $row['destination_account_backup_key']] ?? null)
                    : null;
                $catId = isset($row['category_backup_key']) && $row['category_backup_key'] !== null
                    ? ($categoryMap[(int) $row['category_backup_key']] ?? null)
                    : null;

                Transaction::create([
                    'user_id' => $user->id,
                    'type' => TransactionType::from((string) $row['type']),
                    'account_id' => $accountId,
                    'destination_account_id' => $destId,
                    'category_id' => $catId,
                    'amount' => (string) $row['amount'],
                    'currency' => (string) ($row['currency'] ?? 'COP'),
                    'exchange_rate' => (string) ($row['exchange_rate'] ?? '1.000000'),
                    'transaction_date' => (string) $row['transaction_date'],
                    'description' => (string) $row['description'],
                    'notes' => $row['notes'] ?? null,
                    'reference' => $row['reference'] ?? null,
                ]);
                $txCount++;
            }

            // 6. Presupuestos
            $budgetCount = 0;
            foreach ($data['budgets'] ?? [] as $row) {
                $catId = $categoryMap[(int) $row['category_backup_key']] ?? null;
                if ($catId === null) {
                    continue;
                }
                Budget::create([
                    'user_id' => $user->id,
                    'category_id' => $catId,
                    'year' => (int) $row['year'],
                    'month' => (int) $row['month'],
                    'amount' => (string) $row['amount'],
                    'currency' => (string) ($row['currency'] ?? 'COP'),
                    'alert_threshold' => (int) ($row['alert_threshold'] ?? 80),
                    'notes' => $row['notes'] ?? null,
                ]);
                $budgetCount++;
            }

            // 7. Recurrentes
            $recCount = 0;
            foreach ($data['recurring_transactions'] ?? [] as $row) {
                $accountId = $accountMap[(int) $row['account_backup_key']] ?? null;
                if ($accountId === null) {
                    continue;
                }
                RecurringTransaction::create([
                    'user_id' => $user->id,
                    'type' => TransactionType::from((string) $row['type']),
                    'account_id' => $accountId,
                    'destination_account_id' => isset($row['destination_account_backup_key']) && $row['destination_account_backup_key'] !== null
                        ? ($accountMap[(int) $row['destination_account_backup_key']] ?? null)
                        : null,
                    'category_id' => isset($row['category_backup_key']) && $row['category_backup_key'] !== null
                        ? ($categoryMap[(int) $row['category_backup_key']] ?? null)
                        : null,
                    'amount' => (string) $row['amount'],
                    'currency' => (string) ($row['currency'] ?? 'COP'),
                    'description' => (string) $row['description'],
                    'notes' => $row['notes'] ?? null,
                    'frequency' => RecurrenceFrequency::from((string) $row['frequency']),
                    'start_date' => (string) $row['start_date'],
                    'next_run_date' => (string) $row['next_run_date'],
                    'end_date' => $row['end_date'] ?? null,
                    'auto_create' => (bool) ($row['auto_create'] ?? true),
                    'is_active' => (bool) ($row['is_active'] ?? true),
                ]);
                $recCount++;
            }

            // 8. Metas de ahorro
            $goalCount = 0;
            foreach ($data['savings_goals'] ?? [] as $row) {
                SavingsGoal::create([
                    'user_id' => $user->id,
                    'account_id' => isset($row['account_backup_key']) && $row['account_backup_key'] !== null
                        ? ($accountMap[(int) $row['account_backup_key']] ?? null)
                        : null,
                    'name' => (string) $row['name'],
                    'target_amount' => (string) $row['target_amount'],
                    'current_amount' => (string) ($row['current_amount'] ?? '0.00'),
                    'currency' => (string) ($row['currency'] ?? 'COP'),
                    'target_date' => $row['target_date'] ?? null,
                    'status' => SavingsGoalStatus::from((string) ($row['status'] ?? 'active')),
                    'color' => (string) ($row['color'] ?? '#0d9488'),
                    'notes' => $row['notes'] ?? null,
                ]);
                $goalCount++;
            }

            // 9. Eventos planeados
            $eventCount = 0;
            foreach ($data['planned_expense_events'] ?? [] as $row) {
                PlannedExpenseEvent::create([
                    'user_id' => $user->id,
                    'category_id' => isset($row['category_backup_key']) && $row['category_backup_key'] !== null
                        ? ($categoryMap[(int) $row['category_backup_key']] ?? null)
                        : null,
                    'account_id' => isset($row['account_backup_key']) && $row['account_backup_key'] !== null
                        ? ($accountMap[(int) $row['account_backup_key']] ?? null)
                        : null,
                    'title' => (string) $row['title'],
                    'event_type' => PlannedEventType::from((string) ($row['event_type'] ?? 'festivity')),
                    'estimated_amount' => (string) $row['estimated_amount'],
                    'currency' => (string) ($row['currency'] ?? 'COP'),
                    'event_date' => (string) $row['event_date'],
                    'reminder_days_before' => (int) ($row['reminder_days_before'] ?? 3),
                    'notes' => $row['notes'] ?? null,
                ]);
                $eventCount++;
            }

            return [
                'accounts' => count($accountMap),
                'categories' => count($categoryMap),
                'transactions' => $txCount,
                'budgets' => $budgetCount,
                'recurring_transactions' => $recCount,
                'savings_goals' => $goalCount,
                'planned_expense_events' => $eventCount,
            ];
        });
    }
}
