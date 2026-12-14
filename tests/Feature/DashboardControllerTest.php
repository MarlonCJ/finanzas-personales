<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\Category;
use App\Models\User;
use App\Services\DashboardService;
use App\Services\TransactionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_calculates_monthly_kpis_excluding_transfers_from_income_and_expense(): void
    {
        $user = User::factory()->create(['default_currency' => 'COP']);
        $bank = Account::factory()->for($user)->withBalance('1000000.00')->create(['name' => 'Banco']);
        $cash = Account::factory()->for($user)->withBalance('200000.00')->create(['name' => 'Efectivo']);
        $salary = Category::factory()->for($user)->income()->create(['name' => 'Salario']);
        $food = Category::factory()->for($user)->expense()->create(['name' => 'Alimentación']);

        $txService = app(TransactionService::class);

        // Ingreso del mes: +800.000
        $txService->create($user, [
            'type' => TransactionType::Income->value,
            'account_id' => $bank->id,
            'category_id' => $salary->id,
            'amount' => '800000.00',
            'transaction_date' => now()->toDateString(),
            'description' => 'Quincena',
        ]);

        // Gasto del mes: -300.000
        $txService->create($user, [
            'type' => TransactionType::Expense->value,
            'account_id' => $bank->id,
            'category_id' => $food->id,
            'amount' => '300000.00',
            'transaction_date' => now()->toDateString(),
            'description' => 'Supermercado',
        ]);

        // Transferencia del mes: 400.000 (NO debe alterar ingresos ni gastos del mes)
        $txService->create($user, [
            'type' => TransactionType::Transfer->value,
            'account_id' => $bank->id,
            'destination_account_id' => $cash->id,
            'amount' => '400000.00',
            'transaction_date' => now()->toDateString(),
            'description' => 'Retiro a efectivo',
        ]);

        $summary = app(DashboardService::class)->buildMonthlySummary($user);

        // Saldo total consolidado: (1.000.000 + 200.000) + 800.000 - 300.000 = 1.700.000
        $this->assertSame('1700000.00', $summary['totalBalance']);
        $this->assertSame('800000.00', $summary['monthlyIncome']);
        $this->assertSame('300000.00', $summary['monthlyExpense']);
        $this->assertSame('500000.00', $summary['netBalance']);

        // Verificar respuesta HTTP y filtros del dashboard
        $this->actingAs($user)
            ->get(route('dashboard', ['type' => TransactionType::Transfer->value]))
            ->assertOk()
            ->assertSee('Retiro a efectivo')
            ->assertDontSee('Supermercado');
    }
}
