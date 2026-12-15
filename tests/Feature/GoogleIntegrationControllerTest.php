<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\PlannedEventType;
use App\Models\GoogleIntegration;
use App\Models\PlannedExpenseEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GoogleIntegrationControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_view_integrations_and_download_local_excel_backup(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('integrations.index'))
            ->assertOk()
            ->assertSee('Integraciones Google');

        $response = $this->actingAs($user)
            ->post(route('integrations.backups.excel'), []);

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->assertGreaterThan(1000, strlen($response->getContent()));
    }

    public function test_oauth_callback_validates_csrf_state_and_connects_user(): void
    {
        config()->set('services.google.client_id', 'client-id');
        config()->set('services.google.client_secret', 'client-secret');

        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response([
                'access_token' => 'fake-token',
                'refresh_token' => 'fake-refresh',
                'expires_in' => 3600,
            ], 200),
            'https://www.googleapis.com/oauth2/v2/userinfo' => Http::response([
                'email' => 'finanzas@gmail.com',
            ], 200),
        ]);

        $user = User::factory()->create();

        // State inválido rechazado (anti-CSRF OAuth)
        $this->actingAs($user)
            ->withSession(['google_oauth_state' => 'expected-state'])
            ->get(route('integrations.google.callback', ['state' => 'wrong-state', 'code' => 'abc']))
            ->assertRedirect(route('integrations.index'))
            ->assertSessionHas('error');

        // State válido conecta cuenta
        $this->actingAs($user)
            ->withSession(['google_oauth_state' => 'valid-state'])
            ->get(route('integrations.google.callback', ['state' => 'valid-state', 'code' => 'abc']))
            ->assertRedirect(route('integrations.index'))
            ->assertSessionHas('status');

        $this->assertTrue((bool) GoogleIntegration::query()->where('user_id', $user->id)->value('is_connected'));
    }

    public function test_user_can_schedule_and_delete_planned_event_with_idor_protection(): void
    {
        $owner = User::factory()->create();
        $attacker = User::factory()->create();

        $this->actingAs($owner)
            ->post(route('integrations.events.store'), [
                'title' => 'Fiestas de fin de año',
                'event_type' => PlannedEventType::Festivity->value,
                'estimated_amount' => '600000.00',
                'event_date' => '2026-12-31',
                'reminder_days_before' => 5,
            ])
            ->assertRedirect(route('integrations.index'))
            ->assertSessionHas('status');

        $event = PlannedExpenseEvent::query()->where('user_id', $owner->id)->firstOrFail();

        // Anti-IDOR: otro usuario no puede eliminar ni sincronizar el evento
        $this->actingAs($attacker)->delete(route('integrations.events.destroy', $event))->assertForbidden();
        $this->actingAs($attacker)->post(route('integrations.events.sync', $event))->assertForbidden();

        // Propietario sí puede eliminar
        $this->actingAs($owner)
            ->delete(route('integrations.events.destroy', $event))
            ->assertRedirect(route('integrations.index'));

        $this->assertDatabaseMissing('planned_expense_events', ['id' => $event->id]);
    }

    public function test_user_can_save_encrypted_google_credentials_from_web_panel_without_env(): void
    {
        config()->set('services.google.client_id', null);
        config()->set('services.google.client_secret', null);

        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('integrations.google.credentials'), [
                'client_id' => 'panel-client-id.apps.googleusercontent.com',
                'client_secret' => 'GOCSPX-panel-secret',
                'drive_folder_name' => 'Mis Backups Excel',
                'calendar_id' => 'primary',
            ])
            ->assertRedirect(route('integrations.index'))
            ->assertSessionHas('status');

        $integration = $user->fresh()->googleIntegration;
        $this->assertNotNull($integration);
        $this->assertTrue($integration->hasCustomCredentials());
        $this->assertSame('Mis Backups Excel', $integration->drive_folder_name);

        // Confirmar que el secret está cifrado en base de datos
        $rawSecret = \Illuminate\Support\Facades\DB::table('google_integrations')
            ->where('id', $integration->id)
            ->value('custom_client_secret');
        $this->assertNotSame('GOCSPX-panel-secret', $rawSecret);

        // Confirmar que la redirección OAuth usa las credenciales del panel web
        $redirectResponse = $this->actingAs($user)->get(route('integrations.google.connect'));
        $redirectResponse->assertRedirect();
        $this->assertStringContainsString(
            'panel-client-id.apps.googleusercontent.com',
            (string) $redirectResponse->headers->get('Location')
        );
    }
}
