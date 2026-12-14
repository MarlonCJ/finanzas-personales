<?php

declare(strict_types=1);

namespace Tests\Feature\Services;

use App\Enums\BudgetStatus;
use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\Category;
use App\Models\User;
use App\Services\BudgetService;
use App\Services\TransactionService;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BudgetServiceTest extends TestCase
{
    use RefreshDatabase;

    private BudgetService $budgetService;

    private TransactionService $transactionService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->budgetService = app(BudgetService::class);
        $this->transactionService = app(TransactionService::class);
    }

    public function test_parent_category_budget_rolls_up_subcategory_expenses_and_computes_alerts(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->for($user)->withBalance('2000000.00')->create();

        $food = Category::factory()->for($user)->expense()->create(['name' => 'Alimentación']);
        $supermarket = Category::factory()->for($user)->expense()->create([
            'name' => 'Supermercado',
            'parent_id' => $food->id,
        ]);
        $transport = Category::factory()->for($user)->expense()->create(['name' => 'Transporte']);

        // Presupuesto Alimentación: 500.000 (alerta 80%)
        $this->budgetService->create($user, [
            'category_id' => $food->id,
            'year' => 2026,
            'month' => 12,
            'amount' => '500000.00',
            'alert_threshold' => 80,
        ]);

        // Presupuesto Transporte: 200.000 (alerta 80%)
        $this->budgetService->create($user, [
            'category_id' => $transport->id,
            'year' => 2026,
            'month' => 12,
            'amount' => '200000.00',
            'alert_threshold' => 80,
        ]);

        // Gasto directo en Alimentación: 150.000 + Gasto en subcategoría Supermercado: 300.000 = 450.000 (90% -> Warning)
        $this->transactionService->create($user, [
            'type' => TransactionType::Expense->value,
            'account_id' => $account->id,
            'category_id' => $food->id,
            'amount' => '150000.00',
            'transaction_date' => '2026-12-05',
            'description' => 'Panadería',
        ]);

        $this->transactionService->create($user, [
            'type' => TransactionType::Expense->value,
            'account_id' => $account->id,
            'category_id' => $supermarket->id,
            'amount' => '300000.00',
            'transaction_date' => '2026-12-10',
            'description' => 'Mercado',
        ]);

        // Gasto en Transporte: 250.000 (125% -> Exceeded)
        $this->transactionService->create($user, [
            'type' => TransactionType::Expense->value,
            'account_id' => $account->id,
            'category_id' => $transport->id,
            'amount' => '250000.00',
            'transaction_date' => '2026-12-12',
            'description' => 'Gasolina',
        ]);

        $progress = $this->budgetService->getMonthlyProgress($user, 2026, 12);

        $this->assertSame('700000.00', $progress['totalBudgeted']);
        $this->assertSame('700000.00', $progress['totalSpent']);
        $this->assertSame('0.00', $progress['totalRemaining']);
        $this->assertSame(1, $progress['warningCount']);
        $this->assertSame(1, $progress['exceededCount']);

        $foodItem = collect($progress['items'])->firstWhere('budget.category_id', $food->id);
        $this->assertSame('450000.00', $foodItem['spent']);
        $this->assertSame('50000.00', $foodItem['remaining']);
        $this->assertSame(90.0, $foodItem['percentage']);
        $this->assertSame(BudgetStatus::Warning, $foodItem['status']);

        $transportItem = collect($progress['items'])->firstWhere('budget.category_id', $transport->id);
        $this->assertSame('250000.00', $transportItem['spent']);
        $this->assertSame('-50000.00', $transportItem['remaining']);
        $this->assertSame(BudgetStatus::Exceeded, $transportItem['status']);
    }

    public function test_it_copies_previous_month_budgets_idempotently(): void
    {
        $user = User::factory()->create();
        $catA = Category::factory()->for($user)->expense()->create();
        $catB = Category::factory()->for($user)->expense()->create();

        $this->budgetService->create($user, [
            'category_id' => $catA->id,
            'year' => 2026,
            'month' => 11,
            'amount' => '400000.00',
        ]);
        $this->budgetService->create($user, [
            'category_id' => $catB->id,
            'year' => 2026,
            'month' => 11,
            'amount' => '150000.00',
        ]);

        // Ya existe uno en diciembre para catA
        $this->budgetService->create($user, [
            'category_id' => $catA->id,
            'year' => 2026,
            'month' => 12,
            'amount' => '450000.00',
        ]);

        $copied = $this->budgetService->copyFromPreviousMonth($user, 2026, 12);

        $this->assertSame(1, $copied);
        $this->assertSame(2, $user->budgets()->where('year', 2026)->where('month', 12)->count());
    }

    public function test_it_rejects_income_category_or_other_users_category(): void
    {
        $user = User::factory()->create();
        $incomeCat = Category::factory()->for($user)->income()->create();

        $this->expectException(DomainException::class);

        $this->budgetService->create($user, [
            'category_id' => $incomeCat->id,
            'year' => 2026,
            'month' => 12,
            'amount' => '100000.00',
        ]);
    }
}
