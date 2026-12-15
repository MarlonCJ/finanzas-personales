<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Account;
use App\Models\GoogleIntegration;
use App\Models\User;
use App\Services\FullBackupService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RemoteDriveSyncTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_shows_database_update_alert_when_remote_sync_is_enabled(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('ClaveSegura2026!'),
        ]);

        GoogleIntegration::create([
            'user_id' => $user->id,
            'google_email' => 'usuario@gmail.com',
            'access_token' => 'valid-token',
            'refresh_token' => 'refresh-token',
            'token_expires_at' => now()->addHour(),
            'drive_folder_id' => 'folder_12345',
            'drive_folder_name' => 'Finanzas Personales Backups',
            'is_connected' => true,
            'remote_sync_enabled' => true,
        ]);

        $response = $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'ClaveSegura2026!',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertTrue((bool) session('show_drive_sync_prompt'));

        $dashboard = $this->actingAs($user)->get(route('dashboard'));
        $dashboard->assertOk();
        $dashboard->assertSee('Actualiza tu base de datos');
        $dashboard->assertDontSee('Instalar aplicación');

        // Al descartar la alerta desaparece de la sesión
        $this->actingAs($user)
            ->post(route('integrations.sync.dismiss-prompt'))
            ->assertRedirect();

        $this->assertFalse((bool) session('show_drive_sync_prompt'));
    }

    public function test_user_can_sync_latest_backup_from_drive_and_download_json_file(): void
    {
        $user = User::factory()->create();

        Account::create([
            'user_id' => $user->id,
            'name' => 'Cuenta Drive Remota',
            'type' => 'bank',
            'currency' => 'COP',
            'initial_balance' => '250000.00',
            'current_balance' => '250000.00',
            'is_active' => true,
        ]);

        /** @var FullBackupService $backupService */
        $backupService = app(FullBackupService::class);
        $snapshot = $backupService->exportToJson($user);

        // Borramos la cuenta local para simular un segundo dispositivo vacío
        Account::query()->where('user_id', $user->id)->delete();
        $this->assertSame(0, Account::query()->where('user_id', $user->id)->count());

        $integration = GoogleIntegration::create([
            'user_id' => $user->id,
            'google_email' => 'usuario@gmail.com',
            'access_token' => 'valid-token',
            'refresh_token' => 'refresh-token',
            'token_expires_at' => now()->addHour(),
            'drive_folder_id' => 'folder_12345',
            'drive_folder_name' => 'Finanzas Personales Backups',
            'is_connected' => true,
            'remote_sync_enabled' => true,
        ]);

        Http::fake([
            'https://www.googleapis.com/drive/v3/files?*' => Http::response([
                'files' => [
                    [
                        'id' => 'driveFileId98765',
                        'name' => 'respaldo_remoto.json',
                        'size' => (string) $snapshot['sizeBytes'],
                        'modifiedTime' => '2026-12-15T18:00:00Z',
                    ],
                ],
            ], 200),
            'https://www.googleapis.com/drive/v3/files/driveFileId98765?fields=*' => Http::response([
                'id' => 'driveFileId98765',
                'name' => 'respaldo_remoto.json',
                'size' => (string) $snapshot['sizeBytes'],
                'modifiedTime' => '2026-12-15T18:00:00Z',
            ], 200),
            'https://www.googleapis.com/drive/v3/files/driveFileId98765?alt=media' => Http::response(
                $snapshot['json'],
                200,
                ['Content-Type' => 'application/json']
            ),
        ]);

        // 1. Descargar el archivo .json directamente desde Drive
        $download = $this->actingAs($user)
            ->get(route('integrations.state.download-drive', ['googleFileId' => 'driveFileId98765']));

        $download->assertOk();
        $download->assertHeader('Content-Disposition', 'attachment; filename="respaldo_remoto.json"');

        // 2. Sincronizar última copia desde Drive para actualizar los movimientos/cuentas locales
        $sync = $this->actingAs($user)
            ->withSession(['show_drive_sync_prompt' => true])
            ->post(route('integrations.sync.pull-latest'));

        $sync->assertRedirect(route('dashboard'));
        $sync->assertSessionHas('status');
        $this->assertFalse((bool) session('show_drive_sync_prompt'));

        $this->assertDatabaseHas('accounts', [
            'user_id' => $user->id,
            'name' => 'Cuenta Drive Remota',
            'current_balance' => '250000.00',
        ]);

        $integration->refresh();
        $this->assertNotNull($integration->last_drive_sync_at);
        $this->assertSame('driveFileId98765', $integration->last_drive_file_id);
    }

    public function test_user_can_toggle_remote_sync_preference(): void
    {
        $user = User::factory()->create();
        $integration = GoogleIntegration::create([
            'user_id' => $user->id,
            'google_email' => 'usuario@gmail.com',
            'access_token' => 'valid-token',
            'refresh_token' => 'refresh-token',
            'token_expires_at' => now()->addHour(),
            'is_connected' => true,
            'remote_sync_enabled' => true,
        ]);

        $this->actingAs($user)
            ->post(route('integrations.sync.toggle'), ['remote_sync_enabled' => '0'])
            ->assertRedirect(route('integrations.index'));

        $integration->refresh();
        $this->assertFalse($integration->remote_sync_enabled);
    }
}
