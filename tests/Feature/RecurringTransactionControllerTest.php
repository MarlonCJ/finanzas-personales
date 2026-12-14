<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\RecurrenceFrequency;
use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\Category;
use App\Models\RecurringTransaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RecurringTransactionControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_create_execute_toggle_and_delete_recurring_transaction(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->for($user)->withBalance('1000000.00')->create();
        $category = Category::factory()->for($user)->expense()->create(['name' => 'Entretenimiento']);

        // Crear
        $this->actingAs($user)
            ->post(route('recurring.store'), [
                'type' => TransactionType::Expense->value,
                'account_id' => $account->id,
                'category_id' => $category->id,
                'amount' => '45000.00',
                'description' => 'Netflix',
                'frequency' => RecurrenceFrequency::Monthly->value,
                'start_date' => '2026-12-14',
                'auto_create' => '1',
                'is_active' => '1',
            ])
            ->assertRedirect(route('recurring.index'));

        $recurring = RecurringTransaction::query()->where('user_id', $user->id)->firstOrFail();

        // Ejecutar manualmente en 1 clic
        $this->actingAs($user)
            ->from(route('recurring.index'))
            ->post(route('recurring.execute', $recurring))
            ->assertRedirect(route('recurring.index'))
            ->assertSessionHas('status');

        $this->assertSame('955000.00', (string) $account->fresh()->current_balance);
        $this->assertSame('2027-01-14', $recurring->fresh()->next_run_date->toDateString());

        // Pausar
        $this->actingAs($user)
            ->patch(route('recurring.toggle', $recurring))
            ->assertRedirect(route('recurring.index'));
        $this->assertFalse($recurring->fresh()->is_active);

        // Eliminar
        $this->actingAs($user)
            ->delete(route('recurring.destroy', $recurring))
            ->assertRedirect(route('recurring.index'));
        $this->assertDatabaseMissing('recurring_transactions', ['id' => $recurring->id]);
    }

    public function test_it_prevents_idor_on_recurring_transactions(): void
    {
        $owner = User::factory()->create();
        $attacker = User::factory()->create();

        $ownerAccount = Account::factory()->for($owner)->withBalance('500000.00')->create();
        $ownerCategory = Category::factory()->for($owner)->expense()->create();
        $ownerRecurring = RecurringTransaction::factory()->for($owner)->create([
            'account_id' => $ownerAccount->id,
            'category_id' => $ownerCategory->id,
        ]);

        // Intento IDOR de crear usando cuenta ajena
        $attackerCategory = Category::factory()->for($attacker)->expense()->create();
        $this->actingAs($attacker)
            ->post(route('recurring.store'), [
                'type' => TransactionType::Expense->value,
                'account_id' => $ownerAccount->id,
                'category_id' => $attackerCategory->id,
                'amount' => '10000.00',
                'description' => 'IDOR',
                'frequency' => RecurrenceFrequency::Monthly->value,
                'start_date' => '2026-12-14',
            ])
            ->assertSessionHasErrors('account_id');

        // Intento IDOR de ejecutar/editar/pausar/eliminar ajeno
        $this->actingAs($attacker)->get(route('recurring.edit', $ownerRecurring))->assertForbidden();
        $this->actingAs($attacker)->post(route('recurring.execute', $ownerRecurring))->assertForbidden();
        $this->actingAs($attacker)->patch(route('recurring.toggle', $ownerRecurring))->assertForbidden();
        $this->actingAs($attacker)->delete(route('recurring.destroy', $ownerRecurring))->assertForbidden();

        $this->assertSame('500000.00', (string) $ownerAccount->fresh()->current_balance);
    }
}
