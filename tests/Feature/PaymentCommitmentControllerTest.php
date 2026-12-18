<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\AccountType;
use App\Enums\CategoryType;
use App\Enums\CommitmentScheduleType;
use App\Enums\CommitmentStatus;
use App\Models\Account;
use App\Models\Category;
use App\Models\PaymentCommitment;
use App\Models\PaymentCommitmentLog;
use App\Models\User;
use App\Services\SystemNotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentCommitmentControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_view_commitments_module(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('commitments.index'));

        $response->assertOk();
        $response->assertSee('Recordatorios y Compromisos de Pago');
        $response->assertSee('Trazabilidad de pagos realizados');
    }

    public function test_auto_pay_commitment_deducts_from_account_logs_traceability_and_notifies(): void
    {
        $user = User::factory()->create(['default_currency' => 'COP']);
        $account = Account::create([
            'user_id' => $user->id,
            'name' => 'Cuenta Bancolombia',
            'type' => AccountType::Bank,
            'currency' => 'COP',
            'initial_balance' => '1000000.00',
            'current_balance' => '1000000.00',
            'is_active' => true,
        ]);
        $category = Category::create([
            'user_id' => $user->id,
            'name' => 'Servicios',
            'type' => CategoryType::Expense,
            'color' => '#0a2a66',
        ]);

        $today = now()->toDateString();

        $response = $this->actingAs($user)->post(route('commitments.store'), [
            'title' => 'Internet Fibra',
            'creditor' => 'ETB',
            'account_id' => $account->id,
            'category_id' => $category->id,
            'amount' => '120000',
            'schedule_type' => CommitmentScheduleType::CustomDays->value,
            'custom_interval_days' => 20,
            'next_due_date' => $today,
            'remind_days_before' => 3,
            'auto_pay' => '1',
            'notes' => 'Débito automático mensual',
        ]);

        $response->assertRedirect(route('commitments.index'));

        // Verificar que descontó de la cuenta configurada
        $account->refresh();
        $this->assertSame('880000.00', (string) $account->current_balance);

        // Verificar trazabilidad
        $log = PaymentCommitmentLog::query()->first();
        $this->assertNotNull($log);
        $this->assertSame('automatic', $log->execution_mode);
        $this->assertSame('1000000.00', (string) $log->account_balance_before);
        $this->assertSame('880000.00', (string) $log->account_balance_after);
        $this->assertNotNull($log->transaction_id);

        // Verificar avance de fecha (+20 días)
        $commitment = PaymentCommitment::query()->firstOrFail();
        $this->assertSame(now()->addDays(20)->toDateString(), $commitment->next_due_date->toDateString());

        // Verificar notificación emitida en el centro de notificaciones
        $notifications = app(SystemNotificationService::class)->forUser($user);
        $titles = array_column($notifications, 'title');
        $this->assertTrue(
            collect($titles)->contains(fn (string $t): bool => str_contains($t, 'Pago automático ejecutado: Internet Fibra')),
            'Debe emitir notificación de pago automático ejecutado.'
        );
    }

    public function test_manual_payment_of_one_time_commitment_marks_completed_and_deducts_balance(): void
    {
        $user = User::factory()->create(['default_currency' => 'COP']);
        $account = Account::create([
            'user_id' => $user->id,
            'name' => 'Efectivo',
            'type' => AccountType::Cash,
            'currency' => 'COP',
            'initial_balance' => '500000.00',
            'current_balance' => '500000.00',
            'is_active' => true,
        ]);

        $commitment = PaymentCommitment::create([
            'user_id' => $user->id,
            'account_id' => $account->id,
            'title' => 'Seguro SOAT',
            'amount' => '350000.00',
            'currency' => 'COP',
            'schedule_type' => CommitmentScheduleType::Once,
            'next_due_date' => now()->addDays(2)->toDateString(),
            'remind_days_before' => 5,
            'auto_pay' => false,
            'status' => CommitmentStatus::Active,
        ]);

        // Antes de pagar, debe aparecer recordatorio en notificaciones
        $beforeNotifs = app(SystemNotificationService::class)->forUser($user);
        $this->assertTrue(
            collect(array_column($beforeNotifs, 'title'))->contains(fn (string $t): bool => str_contains($t, 'Recordatorio de pago: Seguro SOAT'))
        );

        $response = $this->actingAs($user)->post(route('commitments.pay', $commitment));
        $response->assertRedirect(route('commitments.index'));

        $account->refresh();
        $commitment->refresh();

        $this->assertSame('150000.00', (string) $account->current_balance);
        $this->assertSame(CommitmentStatus::Completed, $commitment->status);
        $this->assertDatabaseHas('payment_commitment_logs', [
            'payment_commitment_id' => $commitment->id,
            'execution_mode' => 'manual',
            'status' => 'paid',
        ]);
    }

    public function test_other_user_cannot_pay_or_delete_commitment(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();

        $account = Account::create([
            'user_id' => $owner->id,
            'name' => 'Ahorros',
            'type' => AccountType::Bank,
            'currency' => 'COP',
            'initial_balance' => '200000.00',
            'current_balance' => '200000.00',
            'is_active' => true,
        ]);

        $commitment = PaymentCommitment::create([
            'user_id' => $owner->id,
            'account_id' => $account->id,
            'title' => 'Arriendo',
            'amount' => '100000.00',
            'currency' => 'COP',
            'schedule_type' => CommitmentScheduleType::Monthly,
            'next_due_date' => now()->addDays(5)->toDateString(),
            'remind_days_before' => 3,
            'auto_pay' => false,
            'status' => CommitmentStatus::Active,
        ]);

        $this->actingAs($intruder)->post(route('commitments.pay', $commitment))->assertForbidden();
        $this->actingAs($intruder)->delete(route('commitments.destroy', $commitment))->assertForbidden();
    }
}
