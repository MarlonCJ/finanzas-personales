<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\AccountType;
use App\Enums\CategoryType;
use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnalyticsControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_view_analytics_with_positive_finances(): void
    {
        $user = User::factory()->create(['default_currency' => 'COP']);
        $account = Account::create([
            'user_id' => $user->id,
            'name' => 'Cuenta Principal',
            'type' => AccountType::Bank,
            'currency' => 'COP',
            'initial_balance' => '0.00',
            'current_balance' => '2500000.00',
            'is_active' => true,
            'color' => '#0f766e',
        ]);

        $incomeCat = Category::create([
            'user_id' => $user->id,
            'name' => 'Salario',
            'type' => CategoryType::Income,
            'color' => '#059669',
            'icon' => 'briefcase',
            'is_active' => true,
        ]);

        $expenseCat = Category::create([
            'user_id' => $user->id,
            'name' => 'Alimentación',
            'type' => CategoryType::Expense,
            'color' => '#ea580c',
            'icon' => 'utensils',
            'is_active' => true,
        ]);

        Transaction::create([
            'user_id' => $user->id,
            'account_id' => $account->id,
            'category_id' => $incomeCat->id,
            'type' => TransactionType::Income,
            'amount' => '4000000.00',
            'currency' => 'COP',
            'exchange_rate' => '1.000000',
            'transaction_date' => now()->toDateString(),
            'description' => 'Pago nómina',
        ]);

        Transaction::create([
            'user_id' => $user->id,
            'account_id' => $account->id,
            'category_id' => $expenseCat->id,
            'type' => TransactionType::Expense,
            'amount' => '1500000.00',
            'currency' => 'COP',
            'exchange_rate' => '1.000000',
            'transaction_date' => now()->toDateString(),
            'description' => 'Mercado mensual',
        ]);

        $this->actingAs($user)
            ->get(route('analytics.index', ['meses' => 6]))
            ->assertOk()
            ->assertSee('Gráficos y Análisis')
            ->assertSee('Finanzas muy saludables')
            ->assertSee('Alimentación')
            ->assertSee('Recomendaciones para ti');
    }

    public function test_analytics_detects_negative_finances_and_gives_deficit_recommendation(): void
    {
        $user = User::factory()->create(['default_currency' => 'COP']);
        $account = Account::create([
            'user_id' => $user->id,
            'name' => 'Efectivo',
            'type' => AccountType::Cash,
            'currency' => 'COP',
            'initial_balance' => '1000000.00',
            'current_balance' => '200000.00',
            'is_active' => true,
            'color' => '#0f766e',
        ]);

        $expenseCat = Category::create([
            'user_id' => $user->id,
            'name' => 'Vivienda',
            'type' => CategoryType::Expense,
            'color' => '#2563eb',
            'icon' => 'home',
            'is_active' => true,
        ]);

        Transaction::create([
            'user_id' => $user->id,
            'account_id' => $account->id,
            'category_id' => $expenseCat->id,
            'type' => TransactionType::Expense,
            'amount' => '800000.00',
            'currency' => 'COP',
            'exchange_rate' => '1.000000',
            'transaction_date' => now()->toDateString(),
            'description' => 'Arriendo',
        ]);

        $this->actingAs($user)
            ->get(route('analytics.index', ['meses' => 3]))
            ->assertOk()
            ->assertSee('Finanzas en negativo')
            ->assertSee('reduce el déficit del periodo');
    }
}
