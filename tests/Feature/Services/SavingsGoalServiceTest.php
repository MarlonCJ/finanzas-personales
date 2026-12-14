<?php

declare(strict_types=1);

namespace Tests\Feature\Services;

use App\Enums\SavingsGoalStatus;
use App\Models\Account;
use App\Models\User;
use App\Services\SavingsGoalService;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SavingsGoalServiceTest extends TestCase
{
    use RefreshDatabase;

    private SavingsGoalService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(SavingsGoalService::class);
    }

    public function test_contribute_with_linked_account_transfers_real_balance_and_completes_goal(): void
    {
        $user = User::factory()->create();
        $checking = Account::factory()->for($user)->withBalance('1000000.00')->create(['name' => 'Corriente']);
        $savings = Account::factory()->for($user)->withBalance('200000.00')->create(['name' => 'Ahorros']);

        $goal = $this->service->create($user, [
            'name' => 'Fondo emergencia',
            'account_id' => $savings->id,
            'target_amount' => '500000.00',
            'current_amount' => '200000.00',
        ]);

        // Aporte de 300.000 desde Corriente -> Ahorros (completa la meta!)
        $updated = $this->service->contribute($goal, '300000.00', $checking->id);

        $this->assertSame('500000.00', (string) $updated->current_amount);
        $this->assertSame(SavingsGoalStatus::Completed, $updated->status);
        $this->assertSame('700000.00', (string) $checking->fresh()->current_balance);
        $this->assertSame('500000.00', (string) $savings->fresh()->current_balance);

        // Retiro de 100.000 vuelve la meta a activa
        $afterWithdraw = $this->service->withdraw($updated, '100000.00');
        $this->assertSame('400000.00', (string) $afterWithdraw->current_amount);
        $this->assertSame(SavingsGoalStatus::Active, $afterWithdraw->status);
    }

    public function test_cannot_withdraw_more_than_current_amount(): void
    {
        $user = User::factory()->create();
        $goal = $this->service->create($user, [
            'name' => 'Viaje',
            'target_amount' => '1000000.00',
            'current_amount' => '100000.00',
        ]);

        $this->expectException(DomainException::class);

        $this->service->withdraw($goal, '150000.00');
    }
}
