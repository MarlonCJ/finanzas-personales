<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\Budget;
use App\Models\Category;
use App\Models\User;
use App\Services\TransactionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BudgetControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_crud_budgets_and_see_progress_and_copy_previous(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->for($user)->withBalance('1000000.00')->create();
        $food = Category::factory()->for($user)->expense()->create(['name' => 'Alimentación']);

        // Crear presupuesto para noviembre 2026
        $this->actingAs($user)
            ->post(route('budgets.store'), [
                'category_id' => $food->id,
                'year' => 2026,
                'month' => 11,
                'amount' => '400000.00',
                'alert_threshold' => 80,
            ])
            ->assertRedirect(route('budgets.index', ['year' => 2026, 'month' => 11]));

        $budget = Budget::query()->where('user_id', $user->id)->firstOrFail();

        // Actualizar presupuesto
        $this->actingAs($user)
            ->put(route('budgets.update', $budget), [
                'category_id' => $food->id,
                'year' => 2026,
                'month' => 11,
                'amount' => '500000.00',
                'alert_threshold' => 75,
            ])
            ->assertRedirect(route('budgets.index', ['year' => 2026, 'month' => 11]));

        $this->assertSame('500000.00', (string) $budget->fresh()->amount);

        // Copiar a diciembre 2026
        $this->actingAs($user)
            ->post(route('budgets.copy-previous'), [
                'year' => 2026,
                'month' => 12,
            ])
            ->assertRedirect(route('budgets.index', ['year' => 2026, 'month' => 12]))
            ->assertSessionHas('status');

        // Registrar gasto en diciembre y verificar vista
        app(TransactionService::class)->create($user, [
            'type' => TransactionType::Expense->value,
            'account_id' => $account->id,
            'category_id' => $food->id,
            'amount' => '450000.00',
            'transaction_date' => '2026-12-10',
            'description' => 'Mercado',
        ]);

        $this->actingAs($user)
            ->get(route('budgets.index', ['year' => 2026, 'month' => 12]))
            ->assertOk()
            ->assertSee('Alimentación')
            ->assertSee('Cerca del límite');

        // Eliminar presupuesto de noviembre
        $this->actingAs($user)
            ->delete(route('budgets.destroy', $budget))
            ->assertRedirect(route('budgets.index', ['year' => 2026, 'month' => 11]));

        $this->assertDatabaseMissing('budgets', ['id' => $budget->id]);
    }

    public function test_it_prevents_idor_and_rejects_income_categories_and_duplicates(): void
    {
        $owner = User::factory()->create();
        $attacker = User::factory()->create();

        $ownerExpense = Category::factory()->for($owner)->expense()->create();
        $attackerIncome = Category::factory()->for($attacker)->income()->create();
        $ownerBudget = Budget::factory()->for($owner)->create([
            'category_id' => $ownerExpense->id,
            'year' => 2026,
            'month' => 12,
        ]);

        // IDOR: crear presupuesto con categoría de otro usuario
        $this->actingAs($attacker)
            ->post(route('budgets.store'), [
                'category_id' => $ownerExpense->id,
                'year' => 2026,
                'month' => 12,
                'amount' => '100000.00',
                'alert_threshold' => 80,
            ])
            ->assertSessionHasErrors('category_id');

        // Categoría de ingreso rechazada
        $this->actingAs($attacker)
            ->post(route('budgets.store'), [
                'category_id' => $attackerIncome->id,
                'year' => 2026,
                'month' => 12,
                'amount' => '100000.00',
                'alert_threshold' => 80,
            ])
            ->assertSessionHasErrors('category_id');

        // Duplicado en mismo mes rechazado
        $this->actingAs($owner)
            ->post(route('budgets.store'), [
                'category_id' => $ownerExpense->id,
                'year' => 2026,
                'month' => 12,
                'amount' => '200000.00',
                'alert_threshold' => 80,
            ])
            ->assertSessionHasErrors('category_id');

        // IDOR: editar/eliminar presupuesto ajeno
        $this->actingAs($attacker)->get(route('budgets.edit', $ownerBudget))->assertForbidden();
        $this->actingAs($attacker)->delete(route('budgets.destroy', $ownerBudget))->assertForbidden();
    }
}
