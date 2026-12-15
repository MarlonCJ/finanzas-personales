<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\AccentColor;
use App\Enums\AccountType;
use App\Enums\PlannedEventType;
use App\Enums\RecurrenceFrequency;
use App\Enums\TransactionType;
use App\Enums\UiTheme;
use App\Models\Account;
use App\Models\Budget;
use App\Models\Category;
use App\Models\GoogleIntegration;
use App\Models\PlannedExpenseEvent;
use App\Models\RecurringTransaction;
use App\Models\SavingsGoal;
use App\Models\Transaction;
use App\Models\User;
use App\Services\FullBackupService;
use App\Services\TransactionService;
use App\Services\UserSettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class FullBackupAndRestoreTest extends TestCase
{
    use RefreshDatabase;

    public function test_full_local_backup_and_restore_preserves_all_entities_and_balances(): void
    {
        $user = User::factory()->create(['default_currency' => 'COP']);
        app(UserSettingsService::class)->updatePreferences($user, [
            'theme' => UiTheme::Dark->value,
            'accent_color' => AccentColor::Indigo->value,
            'hide_balances' => true,
            'show_decimals' => true,
        ]);

        $bank = Account::factory()->for($user)->withBalance('1000000.00')->create(['name' => 'Banco', 'type' => AccountType::Bank]);
        $cash = Account::factory()->for($user)->withBalance('200000.00')->create(['name' => 'Efectivo', 'type' => AccountType::Cash]);

        $food = Category::factory()->for($user)->expense()->create(['name' => 'Alimentación']);
        $supermarket = Category::factory()->for($user)->expense()->create(['name' => 'Supermercado', 'parent_id' => $food->id]);

        app(TransactionService::class)->create($user, [
            'type' => TransactionType::Expense->value,
            'account_id' => $bank->id,
            'category_id' => $supermarket->id,
            'amount' => '150000.00',
            'transaction_date' => '2026-12-10',
            'description' => 'Mercado',
        ]);

        Budget::factory()->for($user)->create([
            'category_id' => $food->id,
            'year' => 2026,
            'month' => 12,
            'amount' => '500000.00',
        ]);

        RecurringTransaction::factory()->for($user)->create([
            'account_id' => $bank->id,
            'category_id' => $food->id,
            'description' => 'Mercado mensual',
            'frequency' => RecurrenceFrequency::Monthly,
        ]);

        SavingsGoal::factory()->for($user)->create([
            'account_id' => $bank->id,
            'name' => 'Fondo',
            'target_amount' => '2000000.00',
            'current_amount' => '400000.00',
        ]);

        PlannedExpenseEvent::create([
            'user_id' => $user->id,
            'category_id' => $food->id,
            'account_id' => $bank->id,
            'title' => 'Cena Navidad',
            'event_type' => PlannedEventType::Festivity,
            'estimated_amount' => '300000.00',
            'currency' => 'COP',
            'event_date' => '2026-12-24',
            'reminder_days_before' => 3,
        ]);

        // 1. Descargar backup JSON
        $download = $this->actingAs($user)->post(route('integrations.state.download'));
        $download->assertOk();
        $jsonContent = $download->getContent();

        // 2. Simular instalación limpia en otro PC (otro usuario vacío) y restaurar desde archivo local
        $newPcUser = User::factory()->create();
        $file = UploadedFile::fake()->createWithContent('backup.json', $jsonContent);

        $this->actingAs($newPcUser)
            ->post(route('integrations.state.restore-local'), ['backup_file' => $file])
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('status');

        $this->assertSame(2, $newPcUser->accounts()->count());
        $this->assertSame('850000.00', (string) $newPcUser->accounts()->where('name', 'Banco')->firstOrFail()->current_balance);
        $this->assertSame(2, $newPcUser->categories()->count());
        $this->assertNotNull($newPcUser->categories()->where('name', 'Supermercado')->firstOrFail()->parent_id);
        $this->assertSame(1, $newPcUser->transactions()->count());
        $this->assertSame(1, $newPcUser->budgets()->count());
        $this->assertSame(1, $newPcUser->recurringTransactions()->count());
        $this->assertSame(1, $newPcUser->savingsGoals()->count());
        $this->assertSame(1, $newPcUser->plannedExpenseEvents()->count());
        $this->assertSame(UiTheme::Dark, $newPcUser->fresh()->effectiveSetting()->theme);
        $this->assertSame(AccentColor::Indigo, $newPcUser->fresh()->effectiveSetting()->accent_color);
    }

    public function test_tampered_backup_file_is_rejected_by_sha256_checksum(): void
    {
        $user = User::factory()->create();
        $snapshot = app(FullBackupService::class)->exportToJson($user);
        $tampered = str_replace('Finanzas Personales', 'Alterado', $snapshot['json']);
        // Modificar también data para romper el checksum
        $decoded = json_decode($tampered, true);
        $decoded['data']['default_currency'] = 'USD';
        $badFile = UploadedFile::fake()->createWithContent('bad.json', json_encode($decoded));

        $this->actingAs($user)
            ->post(route('integrations.state.restore-local'), ['backup_file' => $badFile])
            ->assertRedirect(route('integrations.index'))
            ->assertSessionHas('error');
    }

    public function test_user_can_upload_discover_and_restore_state_backup_from_google_drive(): void
    {
        $sourceUser = User::factory()->create();
        Account::factory()->for($sourceUser)->withBalance('750000.00')->create(['name' => 'Nequi']);
        $snapshot = app(FullBackupService::class)->exportToJson($sourceUser);

        $pcUser = User::factory()->create();
        GoogleIntegration::create([
            'user_id' => $pcUser->id,
            'google_email' => 'pc@gmail.com',
            'access_token' => 'fake-token',
            'refresh_token' => 'fake-refresh',
            'token_expires_at' => now()->addHour(),
            'drive_folder_id' => 'folder_existing',
            'drive_folder_name' => 'Finanzas Personales Backups',
            'is_connected' => true,
        ]);

        Http::fake([
            'https://www.googleapis.com/upload/drive/v3/files*' => Http::response([
                'id' => 'drive_state_123',
                'name' => $snapshot['fileName'],
                'webViewLink' => 'https://drive.google.com/file/d/drive_state_123/view',
                'size' => (string) $snapshot['sizeBytes'],
            ], 200),
            'https://www.googleapis.com/drive/v3/files?*' => Http::response([
                'files' => [
                    [
                        'id' => 'drive_state_123',
                        'name' => $snapshot['fileName'],
                        'size' => (string) $snapshot['sizeBytes'],
                        'modifiedTime' => now()->toIso8601String(),
                    ],
                ],
            ], 200),
            'https://www.googleapis.com/drive/v3/files/drive_state_123*' => Http::response($snapshot['json'], 200),
        ]);

        // Subir estado a Drive
        $this->actingAs($pcUser)
            ->post(route('integrations.state.upload-drive'))
            ->assertRedirect(route('integrations.index'))
            ->assertSessionHas('status');

        // Descubrir copias en Drive
        $this->actingAs($pcUser)
            ->get(route('integrations.index', ['buscar_drive' => 1]))
            ->assertOk()
            ->assertSee($snapshot['fileName']);

        // Restaurar desde Drive en este PC
        $this->actingAs($pcUser)
            ->post(route('integrations.state.restore-drive'), ['google_file_id' => 'drive_state_123'])
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('status');

        $this->assertSame('750000.00', (string) $pcUser->accounts()->where('name', 'Nequi')->firstOrFail()->current_balance);
    }
}
