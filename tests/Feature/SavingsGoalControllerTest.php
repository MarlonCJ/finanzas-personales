<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\SavingsGoalStatus;
use App\Models\Account;
use App\Models\SavingsGoal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SavingsGoalControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_crud_contribute_and_withdraw_from_savings_goal(): void
    {
        $user = User::factory()->create();
        $checking = Account::factory()->for($user)->withBalance('1000000.00')->create(['name' => 'Corriente']);
        $savings = Account::factory()->for($user)->withBalance('100000.00')->create(['name' => 'Ahorros']);

        // Crear meta
        $this->actingAs($user)
            ->post(route('goals.store'), [
                'name' => 'Viaje',
                'account_id' => $savings->id,
                'target_amount' => '500000.00',
                'current_amount' => '100000.00',
                'color' => '#0d9488',
            ])
            ->assertRedirect(route('goals.index'));

        $goal = SavingsGoal::query()->where('user_id', $user->id)->firstOrFail();

        // Aportar con transferencia automática desde cuenta corriente
        $this->actingAs($user)
            ->post(route('goals.contribute', $goal), [
                'amount' => '400000.00',
                'from_account_id' => $checking->id,
            ])
            ->assertRedirect(route('goals.index'));

        $this->assertSame('500000.00', (string) $goal->fresh()->current_amount);
        $this->assertSame(SavingsGoalStatus::Completed, $goal->fresh()->status);
        $this->assertSame('600000.00', (string) $checking->fresh()->current_balance);
        $this->assertSame('500000.00', (string) $savings->fresh()->current_balance);

        // Retirar
        $this->actingAs($user)
            ->post(route('goals.withdraw', $goal), [
                'amount' => '50000.00',
            ])
            ->assertRedirect(route('goals.index'));

        $this->assertSame('450000.00', (string) $goal->fresh()->current_amount);
        $this->assertSame(SavingsGoalStatus::Active, $goal->fresh()->status);

        // Eliminar
        $this->actingAs($user)
            ->delete(route('goals.destroy', $goal))
            ->assertRedirect(route('goals.index'));
        $this->assertDatabaseMissing('savings_goals', ['id' => $goal->id]);
    }

    public function test_it_prevents_idor_on_savings_goals(): void
    {
        $owner = User::factory()->create();
        $attacker = User::factory()->create();

        $ownerAccount = Account::factory()->for($owner)->create();
        $ownerGoal = SavingsGoal::factory()->for($owner)->create(['current_amount' => '100000.00']);

        // Intento IDOR al crear meta vinculada a cuenta ajena
        $this->actingAs($attacker)
            ->post(route('goals.store'), [
                'name' => 'Meta ajena',
                'account_id' => $ownerAccount->id,
                'target_amount' => '500000.00',
            ])
            ->assertSessionHasErrors('account_id');

        // Intento IDOR de editar/aportar/retirar/eliminar meta ajena
        $this->actingAs($attacker)->get(route('goals.edit', $ownerGoal))->assertForbidden();
        $this->actingAs($attacker)->post(route('goals.contribute', $ownerGoal), ['amount' => '10000'])->assertForbidden();
        $this->actingAs($attacker)->post(route('goals.withdraw', $ownerGoal), ['amount' => '10000'])->assertForbidden();
        $this->actingAs($attacker)->delete(route('goals.destroy', $ownerGoal))->assertForbidden();
    }
}
