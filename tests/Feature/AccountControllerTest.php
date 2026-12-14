<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\AccountType;
use App\Models\Account;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_crud_own_accounts(): void
    {
        $user = User::factory()->create();

        // Crear
        $this->actingAs($user)
            ->post(route('accounts.store'), [
                'name' => 'Bancolombia Ahorros',
                'type' => AccountType::Bank->value,
                'currency' => 'COP',
                'initial_balance' => '1500000.00',
                'color' => '#0f766e',
                'is_active' => '1',
            ])
            ->assertRedirect(route('accounts.index'));

        $account = Account::query()->where('user_id', $user->id)->firstOrFail();
        $this->assertSame('1500000.00', (string) $account->current_balance);

        // Listar
        $this->actingAs($user)
            ->get(route('accounts.index'))
            ->assertOk()
            ->assertSee('Bancolombia Ahorros');

        // Actualizar
        $this->actingAs($user)
            ->put(route('accounts.update', $account), [
                'name' => 'Bancolombia Principal',
                'type' => AccountType::Bank->value,
                'currency' => 'COP',
                'initial_balance' => '1600000.00',
                'color' => '#0284c7',
                'is_active' => '1',
            ])
            ->assertRedirect(route('accounts.index'));

        $this->assertSame('Bancolombia Principal', $account->fresh()->name);
        $this->assertSame('1600000.00', (string) $account->fresh()->current_balance);

        // Eliminar sin movimientos
        $this->actingAs($user)
            ->delete(route('accounts.destroy', $account))
            ->assertRedirect(route('accounts.index'));

        $this->assertDatabaseMissing('accounts', ['id' => $account->id]);
    }

    public function test_account_with_transactions_cannot_be_deleted(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->for($user)->create();
        $category = Category::factory()->for($user)->expense()->create();
        Transaction::factory()->for($user)->create([
            'account_id' => $account->id,
            'category_id' => $category->id,
        ]);

        $this->actingAs($user)
            ->delete(route('accounts.destroy', $account))
            ->assertRedirect(route('accounts.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('accounts', ['id' => $account->id]);
    }

    public function test_user_cannot_access_or_modify_another_users_account(): void
    {
        $owner = User::factory()->create();
        $attacker = User::factory()->create();
        $account = Account::factory()->for($owner)->create(['name' => 'Cuenta Privada']);

        $this->actingAs($attacker)
            ->get(route('accounts.index'))
            ->assertOk()
            ->assertDontSee('Cuenta Privada');

        $this->actingAs($attacker)
            ->get(route('accounts.edit', $account))
            ->assertForbidden();

        $this->actingAs($attacker)
            ->put(route('accounts.update', $account), [
                'name' => 'Hackeada',
                'type' => AccountType::Cash->value,
                'currency' => 'COP',
                'initial_balance' => '0',
                'is_active' => '1',
            ])
            ->assertForbidden();

        $this->actingAs($attacker)
            ->delete(route('accounts.destroy', $account))
            ->assertForbidden();

        $this->assertSame('Cuenta Privada', $account->fresh()->name);
    }
}
