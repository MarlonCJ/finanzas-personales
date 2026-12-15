<?php

declare(strict_types=1);

namespace Tests\Feature\Services;

use App\Enums\PlannedEventType;
use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\Category;
use App\Models\GoogleIntegration;
use App\Models\User;
use App\Services\ExcelBackupService;
use App\Services\GoogleCalendarService;
use App\Services\GoogleDriveBackupService;
use App\Services\GoogleOAuthService;
use App\Services\TransactionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class GoogleIntegrationServicesTest extends TestCase
{
    use RefreshDatabase;

    public function test_excel_backup_generates_valid_four_sheet_xlsx_workbook(): void
    {
        $user = User::factory()->create(['name' => 'María López']);
        $account = Account::factory()->for($user)->withBalance('1000000.00')->create(['name' => 'Bancolombia']);
        $category = Category::factory()->for($user)->expense()->create(['name' => 'Alimentación']);

        app(TransactionService::class)->create($user, [
            'type' => TransactionType::Expense->value,
            'account_id' => $account->id,
            'category_id' => $category->id,
            'amount' => '75000.00',
            'transaction_date' => '2026-12-10',
            'description' => '=SUM(A1:A2)',
        ]);

        $result = app(ExcelBackupService::class)->generateBackup($user);

        $this->assertSame(1, $result['transactionsCount']);
        $this->assertGreaterThan(1000, $result['sizeBytes']);
        $this->assertStringEndsWith('.xlsx', $result['fileName']);

        $tmp = tempnam(sys_get_temp_dir(), 'test_xlsx_');
        file_put_contents($tmp, $result['binary']);
        $spreadsheet = IOFactory::load($tmp);
        @unlink($tmp);

        $this->assertSame(
            ['Resumen', 'Movimientos', 'Cuentas', 'Presupuestos y Metas'],
            $spreadsheet->getSheetNames()
        );
        // Verificar neutralización de fórmula
        $this->assertSame("'=SUM(A1:A2)", $spreadsheet->getSheetByName('Movimientos')?->getCell('C2')->getValue());
    }

    public function test_google_oauth_stores_encrypted_tokens_and_drive_and_calendar_work_with_fake_http(): void
    {
        config()->set('services.google.client_id', 'test-client-id');
        config()->set('services.google.client_secret', 'test-client-secret');
        config()->set('services.google.redirect_uri', 'http://localhost:8000/integraciones/google/callback');

        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response([
                'access_token' => 'ya29.fake-access-token',
                'refresh_token' => '1//fake-refresh-token',
                'expires_in' => 3600,
            ], 200),
            'https://www.googleapis.com/oauth2/v2/userinfo' => Http::response([
                'email' => 'usuario@gmail.com',
            ], 200),
            'https://www.googleapis.com/drive/v3/files*' => Http::response([
                'id' => 'folder_123',
            ], 200),
            'https://www.googleapis.com/upload/drive/v3/files*' => Http::response([
                'id' => 'file_999',
                'name' => 'Backup_Finanzas.xlsx',
                'webViewLink' => 'https://drive.google.com/file/d/file_999/view',
                'size' => '4200',
            ], 200),
            'https://www.googleapis.com/calendar/v3/calendars/*/events' => Http::response([
                'id' => 'evt_777',
                'htmlLink' => 'https://calendar.google.com/event?eid=evt_777',
            ], 200),
            'https://www.googleapis.com/calendar/v3/calendars/*/events/*' => Http::response([], 204),
        ]);

        $user = User::factory()->create();

        // 1. OAuth callback y cifrado en BD
        $integration = app(GoogleOAuthService::class)->handleCallback($user, 'fake-code');
        $this->assertTrue($integration->is_connected);
        $this->assertSame('usuario@gmail.com', $integration->google_email);
        $this->assertSame('ya29.fake-access-token', $integration->access_token);

        // Confirmar que el valor crudo en BD está cifrado (no texto plano)
        $rawToken = DB::table('google_integrations')->where('id', $integration->id)->value('access_token');
        $this->assertNotSame('ya29.fake-access-token', $rawToken);

        // 2. Subida de backup Excel a Google Drive
        $backup = app(GoogleDriveBackupService::class)->uploadExcelBackup($user->fresh());
        $this->assertSame('completed', $backup->status);
        $this->assertSame('file_999', $backup->google_file_id);
        $this->assertSame('folder_123', GoogleIntegration::query()->where('user_id', $user->id)->value('drive_folder_id'));

        // 3. Crear y eliminar evento de festividad en Google Calendar
        $event = app(GoogleCalendarService::class)->createPlannedEvent($user->fresh(), [
            'title' => 'Regalos de Navidad',
            'event_type' => PlannedEventType::Festivity->value,
            'estimated_amount' => '800000.00',
            'event_date' => '2026-12-24',
            'reminder_days_before' => 5,
        ]);

        $this->assertSame('evt_777', $event->google_event_id);
        $this->assertNotNull($event->synced_at);

        app(GoogleCalendarService::class)->deletePlannedEvent($event);
        $this->assertDatabaseMissing('planned_expense_events', ['id' => $event->id]);
    }
}
