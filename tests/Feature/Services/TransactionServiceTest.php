<?php

declare(strict_types=1);

namespace Tests\Feature\Services;

use App\Enums\AccountType;
use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\Category;
use App\Models\User;
use App\Services\AccountService;
use App\Services\DefaultCategorySeederService;
use App\Services\TransactionService;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransactionServiceTest extends TestCase
{
    use RefreshDatabase;

    private TransactionService $transactionService;

    private AccountService $accountService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->transactionService = app(TransactionService::class);
        $this->accountService = app(AccountService::class);
    }

    public function test_income_expense_and_transfer_update_balances_atomically(): void
    {
        $user = User::factory()->create();
        $bank = Account::factory()->for($user)->withBalance('1000000.00')->create(['type' => AccountType::Bank]);
        $cash = Account::factory()->for($user)->withBalance('200000.00')->create(['type' => AccountType::Cash]);
        $salaryCategory = Category::factory()->for($user)->income()->create(['name' => 'Salario']);
        $foodCategory = Category::factory()->for($user)->expense()->create(['name' => 'Alimentación']);

        // 1. Ingreso de 500.000,50 al banco
        $income = $this->transactionService->create($user, [
            'type' => TransactionType::Income->value,
            'account_id' => $bank->id,
            'category_id' => $salaryCategory->id,
            'amount' => '500000.50',
            'transaction_date' => '2026-12-14',
            'description' => 'Pago quincena',
        ]);

        $this->assertSame('1500000.50', (string) $bank->fresh()->current_balance);

        // 2. Gasto de 120.000,25 del banco
        $expense = $this->transactionService->create($user, [
            'type' => TransactionType::Expense->value,
            'account_id' => $bank->id,
            'category_id' => $foodCategory->id,
            'amount' => '120000.25',
            'transaction_date' => '2026-12-14',
            'description' => 'Mercado',
        ]);

        $this->assertSame('1380000.25', (string) $bank->fresh()->current_balance);

        // 3. Transferencia de 300.000,00 del banco a efectivo
        $transfer = $this->transactionService->create($user, [
            'type' => TransactionType::Transfer->value,
            'account_id' => $bank->id,
            'destination_account_id' => $cash->id,
            'amount' => '300000.00',
            'transaction_date' => '2026-12-14',
            'description' => 'Retiro cajero',
        ]);

        $this->assertNull($transfer->category_id);
        $this->assertSame('1080000.25', (string) $bank->fresh()->current_balance);
        $this->assertSame('500000.00', (string) $cash->fresh()->current_balance);

        // 4. Editar el gasto: cambiar monto a 200.000,00 y moverlo a efectivo
        $this->transactionService->update($expense, [
            'type' => TransactionType::Expense->value,
            'account_id' => $cash->id,
            'category_id' => $foodCategory->id,
            'amount' => '200000.00',
            'transaction_date' => '2026-12-14',
            'description' => 'Mercado en efectivo',
        ]);

        // Banco recupera 120.000,25 -> 1.200.000,50; Efectivo pierde 200.000,00 -> 300.000,00
        $this->assertSame('1200000.50', (string) $bank->fresh()->current_balance);
        $this->assertSame('300000.00', (string) $cash->fresh()->current_balance);

        // 5. Eliminar la transferencia y el ingreso
        $this->transactionService->delete($transfer);
        $this->assertSame('1500000.50', (string) $bank->fresh()->current_balance);
        $this->assertSame('0.00', (string) $cash->fresh()->current_balance);

        $this->transactionService->delete($income);
        $this->assertSame('1000000.00', (string) $bank->fresh()->current_balance);
    }

    public function test_it_prevents_idor_when_using_another_users_account_or_category(): void
    {
        $owner = User::factory()->create();
        $attacker = User::factory()->create();

        $victimAccount = Account::factory()->for($owner)->withBalance('500000.00')->create();
        $attackerCategory = Category::factory()->for($attacker)->expense()->create();

        $this->expectException(DomainException::class);

        $this->transactionService->create($attacker, [
            'type' => TransactionType::Expense->value,
            'account_id' => $victimAccount->id,
            'category_id' => $attackerCategory->id,
            'amount' => '10000.00',
            'transaction_date' => '2026-12-14',
            'description' => 'Intento IDOR',
        ]);
    }

    public function test_updating_account_initial_balance_adjusts_current_balance_by_delta(): void
    {
        $user = User::factory()->create();
        $account = $this->accountService->create($user, [
            'name' => 'Ahorros',
            'type' => AccountType::Bank->value,
            'initial_balance' => '100000.00',
        ]);

        $category = Category::factory()->for($user)->income()->create();
        $this->transactionService->create($user, [
            'type' => TransactionType::Income->value,
            'account_id' => $account->id,
            'category_id' => $category->id,
            'amount' => '50000.00',
            'transaction_date' => '2026-12-14',
            'description' => 'Bono',
        ]);

        $updated = $this->accountService->update($account, [
            'initial_balance' => '120000.00',
        ]);

        $this->assertSame('120000.00', (string) $updated->initial_balance);
        $this->assertSame('170000.00', (string) $updated->current_balance);
    }

    public function test_default_category_seeder_is_idempotent(): void
    {
        $user = User::factory()->create();
        $seeder = app(DefaultCategorySeederService::class);

        $seeder->seedForUser($user);
        $firstCount = $user->categories()->count();

        $seeder->seedForUser($user);
        $secondCount = $user->categories()->count();

        $this->assertGreaterThan(10, $firstCount);
        $this->assertSame($firstCount, $secondCount);
    }

    public function test_policies_isolate_resources_between_users(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();

        $account = Account::factory()->for($owner)->create();
        $category = Category::factory()->for($owner)->expense()->create();

        $this->assertTrue($owner->can('view', $account));
        $this->assertFalse($other->can('view', $account));
        $this->assertFalse($other->can('update', $account));
        $this->assertFalse($other->can('delete', $account));

        $this->assertTrue($owner->can('update', $category));
        $this->assertFalse($other->can('update', $category));
    }
}
