<?php

declare(strict_types=1);

namespace Tests\Feature\Services;

use App\Enums\RecurrenceFrequency;
use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\Category;
use App\Models\User;
use App\Services\RecurringTransactionService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RecurringTransactionServiceTest extends TestCase
{
    use RefreshDatabase;

    private RecurringTransactionService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(RecurringTransactionService::class);
    }

    public function test_executing_recurring_transaction_creates_transaction_updates_balance_and_advances_date(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->for($user)->withBalance('1000000.00')->create();
        $category = Category::factory()->for($user)->expense()->create(['name' => 'Vivienda']);

        // Probar avance de fin de mes sin overflow (31 enero -> 28 febrero)
        $recurring = $this->service->create($user, [
            'type' => TransactionType::Expense->value,
            'account_id' => $account->id,
            'category_id' => $category->id,
            'amount' => '450000.00',
            'description' => 'Arriendo',
            'frequency' => RecurrenceFrequency::Monthly->value,
            'start_date' => '2026-01-31',
            'next_run_date' => '2026-01-31',
            'auto_create' => true,
        ]);

        $tx = $this->service->execute($recurring, CarbonImmutable::parse('2026-01-31'));

        $this->assertSame('450000.00', (string) $tx->amount);
        $this->assertSame('550000.00', (string) $account->fresh()->current_balance);
        $this->assertSame('2026-02-28', $recurring->fresh()->next_run_date->toDateString());
        $this->assertNotNull($recurring->fresh()->last_run_at);
    }

    public function test_process_due_only_executes_auto_create_due_items_and_respects_end_date(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->for($user)->withBalance('500000.00')->create();
        $category = Category::factory()->for($user)->expense()->create();

        // Due + auto_create + end_date hoy (debe ejecutarse y desactivarse)
        $autoDue = $this->service->create($user, [
            'type' => TransactionType::Expense->value,
            'account_id' => $account->id,
            'category_id' => $category->id,
            'amount' => '50000.00',
            'description' => 'Cuota final',
            'frequency' => RecurrenceFrequency::Monthly->value,
            'start_date' => '2026-12-14',
            'next_run_date' => '2026-12-14',
            'end_date' => '2026-12-14',
            'auto_create' => true,
        ]);

        // Due pero auto_create = false (solo recordatorio, no debe ejecutarse automáticamente)
        $manualDue = $this->service->create($user, [
            'type' => TransactionType::Expense->value,
            'account_id' => $account->id,
            'category_id' => $category->id,
            'amount' => '80000.00',
            'description' => 'Servicios manuales',
            'frequency' => RecurrenceFrequency::Monthly->value,
            'start_date' => '2026-12-14',
            'next_run_date' => '2026-12-14',
            'auto_create' => false,
        ]);

        $processed = $this->service->processDue(CarbonImmutable::parse('2026-12-14'));

        $this->assertSame(1, $processed);
        $this->assertSame('450000.00', (string) $account->fresh()->current_balance);
        $this->assertFalse($autoDue->fresh()->is_active);
        $this->assertTrue($manualDue->fresh()->is_active);
        $this->assertNull($manualDue->fresh()->last_run_at);
    }
}
