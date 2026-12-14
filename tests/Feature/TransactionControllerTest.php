<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\AccountType;
use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransactionControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_create_edit_and_delete_income_expense_and_transfer(): void
    {
        $user = User::factory()->create();
        $bank = Account::factory()->for($user)->withBalance('1000000.00')->create(['type' => AccountType::Bank]);
        $cash = Account::factory()->for($user)->withBalance('200000.00')->create(['type' => AccountType::Cash]);
        $incomeCat = Category::factory()->for($user)->income()->create();
        $expenseCat = Category::factory()->for($user)->expense()->create();

        // Crear ingreso
        $this->actingAs($user)
            ->post(route('transactions.store'), [
                'type' => TransactionType::Income->value,
                'account_id' => $bank->id,
                'category_id' => $incomeCat->id,
                'amount' => '250000.00',
                'transaction_date' => now()->toDateString(),
                'description' => 'Freelance',
            ])
            ->assertRedirect(route('transactions.index'));

        $this->assertSame('1250000.00', (string) $bank->fresh()->current_balance);

        // Crear transferencia
        $this->actingAs($user)
            ->post(route('transactions.store'), [
                'type' => TransactionType::Transfer->value,
                'account_id' => $bank->id,
                'destination_account_id' => $cash->id,
                'amount' => '150000.00',
                'transaction_date' => now()->toDateString(),
                'description' => 'Retiro efectivo',
            ])
            ->assertRedirect(route('transactions.index'));

        $this->assertSame('1100000.00', (string) $bank->fresh()->current_balance);
        $this->assertSame('350000.00', (string) $cash->fresh()->current_balance);

        $transfer = Transaction::query()
            ->where('user_id', $user->id)
            ->where('type', TransactionType::Transfer)
            ->firstOrFail();

        // Editar transferencia convirtiéndola en gasto desde efectivo
        $this->actingAs($user)
            ->put(route('transactions.update', $transfer), [
                'type' => TransactionType::Expense->value,
                'account_id' => $cash->id,
                'category_id' => $expenseCat->id,
                'amount' => '50000.00',
                'transaction_date' => now()->toDateString(),
                'description' => 'Almuerzo',
            ])
            ->assertRedirect(route('transactions.index'));

        // Banco recupera 150.000 -> 1.250.000; Efectivo pierde 150.000 (reversión) y 50.000 (gasto) -> 150.000
        $this->assertSame('1250000.00', (string) $bank->fresh()->current_balance);
        $this->assertSame('150000.00', (string) $cash->fresh()->current_balance);

        // Eliminar el gasto -> Efectivo vuelve a 200.000
        $this->actingAs($user)
            ->delete(route('transactions.destroy', $transfer))
            ->assertRedirect(route('transactions.index'));

        $this->assertSame('200000.00', (string) $cash->fresh()->current_balance);
        $this->assertDatabaseMissing('transactions', ['id' => $transfer->id]);
    }

    public function test_it_blocks_idor_in_store_update_and_delete(): void
    {
        $owner = User::factory()->create();
        $attacker = User::factory()->create();

        $ownerAccount = Account::factory()->for($owner)->withBalance('500000.00')->create();
        $ownerCategory = Category::factory()->for($owner)->expense()->create();
        $attackerAccount = Account::factory()->for($attacker)->withBalance('100000.00')->create();
        $attackerCategory = Category::factory()->for($attacker)->expense()->create();

        // Intento de crear movimiento usando cuenta ajena
        $this->actingAs($attacker)
            ->post(route('transactions.store'), [
                'type' => TransactionType::Expense->value,
                'account_id' => $ownerAccount->id,
                'category_id' => $attackerCategory->id,
                'amount' => '10000.00',
                'transaction_date' => now()->toDateString(),
                'description' => 'Ataque IDOR cuenta',
            ])
            ->assertSessionHasErrors('account_id');

        // Intento de crear movimiento usando categoría ajena
        $this->actingAs($attacker)
            ->post(route('transactions.store'), [
                'type' => TransactionType::Expense->value,
                'account_id' => $attackerAccount->id,
                'category_id' => $ownerCategory->id,
                'amount' => '10000.00',
                'transaction_date' => now()->toDateString(),
                'description' => 'Ataque IDOR categoría',
            ])
            ->assertSessionHasErrors('category_id');

        // Intento de editar/eliminar movimiento ajeno
        $ownerTx = Transaction::factory()->for($owner)->create([
            'account_id' => $ownerAccount->id,
            'category_id' => $ownerCategory->id,
            'amount' => '25000.00',
        ]);

        $this->actingAs($attacker)->get(route('transactions.edit', $ownerTx))->assertForbidden();
        $this->actingAs($attacker)->delete(route('transactions.destroy', $ownerTx))->assertForbidden();

        $this->assertSame('500000.00', (string) $ownerAccount->fresh()->current_balance);
    }

    public function test_transfer_cannot_use_same_source_and_destination_account(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->for($user)->withBalance('100000.00')->create();

        $this->actingAs($user)
            ->post(route('transactions.store'), [
                'type' => TransactionType::Transfer->value,
                'account_id' => $account->id,
                'destination_account_id' => $account->id,
                'amount' => '10000.00',
                'transaction_date' => now()->toDateString(),
                'description' => 'Transferencia inválida',
            ])
            ->assertSessionHasErrors('destination_account_id');
    }
}
