<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use App\Services\TransactionCsvService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TransactionAttachmentAndCsvTest extends TestCase
{
    use RefreshDatabase;

    public function test_private_attachment_upload_download_idor_protection_and_cleanup(): void
    {
        Storage::fake('local');

        $owner = User::factory()->create();
        $attacker = User::factory()->create();
        $account = Account::factory()->for($owner)->withBalance('500000.00')->create();
        $category = Category::factory()->for($owner)->expense()->create();

        $file = UploadedFile::fake()->create('recibo.pdf', 100, 'application/pdf');

        $this->actingAs($owner)
            ->post(route('transactions.store'), [
                'type' => TransactionType::Expense->value,
                'account_id' => $account->id,
                'category_id' => $category->id,
                'amount' => '35000.00',
                'transaction_date' => '2026-12-14',
                'description' => 'Factura internet',
                'attachment' => $file,
            ])
            ->assertRedirect(route('transactions.index'));

        $tx = Transaction::query()->where('user_id', $owner->id)->firstOrFail();
        $this->assertNotNull($tx->attachment_path);
        Storage::disk('local')->assertExists($tx->attachment_path);

        // Propietario puede descargar/ver comprobante
        $this->actingAs($owner)
            ->get(route('transactions.attachment', $tx))
            ->assertOk();

        // Otro usuario recibe 403 Forbidden (anti-IDOR)
        $this->actingAs($attacker)
            ->get(route('transactions.attachment', $tx))
            ->assertForbidden();

        // Al eliminar el movimiento, el archivo privado se borra del disco
        $path = $tx->attachment_path;
        $this->actingAs($owner)
            ->delete(route('transactions.destroy', $tx))
            ->assertRedirect(route('transactions.index'));

        Storage::disk('local')->assertMissing($path);
    }

    public function test_csv_export_neutralizes_formula_injection_and_respects_filters(): void
    {
        $this->assertSame("'=SUM(A1:A5)", TransactionCsvService::sanitizeCell('=SUM(A1:A5)'));
        $this->assertSame("'+cmd|' /C calc'!A0", TransactionCsvService::sanitizeCell("+cmd|' /C calc'!A0"));
        $this->assertSame('Supermercado', TransactionCsvService::sanitizeCell('Supermercado'));

        $user = User::factory()->create();
        $account = Account::factory()->for($user)->create(['name' => 'Banco']);
        $category = Category::factory()->for($user)->expense()->create(['name' => 'Comida']);

        Transaction::factory()->for($user)->create([
            'type' => TransactionType::Expense,
            'account_id' => $account->id,
            'category_id' => $category->id,
            'amount' => '15000.00',
            'description' => '=HYPERLINK("http://evil.test")',
        ]);

        $response = $this->actingAs($user)->get(route('transactions.export'));
        $response->assertOk();
        $content = $response->streamedContent();

        $this->assertStringContainsString("'=HYPERLINK(", $content);
    }

    public function test_csv_import_creates_transactions_atomically_and_updates_balances(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->for($user)->withBalance('1000000.00')->create(['name' => 'Bancolombia']);
        Category::factory()->for($user)->income()->create(['name' => 'Salario']);
        Category::factory()->for($user)->expense()->create(['name' => 'Supermercado']);

        $csvContent = implode("\n", [
            'fecha,tipo,cuenta,categoria,monto,descripcion,referencia,notas',
            '2026-12-10,ingreso,Bancolombia,Salario,500000.00,Quincena,NOM-1,',
            '2026-12-11,gasto,Bancolombia,Supermercado,120000.50,Mercado semanal,,',
        ]);

        $csvFile = UploadedFile::fake()->createWithContent('import.csv', $csvContent);

        $this->actingAs($user)
            ->post(route('transactions.import'), [
                'csv_file' => $csvFile,
            ])
            ->assertRedirect(route('transactions.index'))
            ->assertSessionHas('status');

        // 1.000.000 + 500.000 - 120.000,50 = 1.379.999,50
        $this->assertSame('1379999.50', (string) $account->fresh()->current_balance);
        $this->assertSame(2, $user->transactions()->count());
    }

    public function test_csv_import_rolls_back_completely_on_invalid_row(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->for($user)->withBalance('1000000.00')->create(['name' => 'Efectivo']);
        Category::factory()->for($user)->expense()->create(['name' => 'Transporte']);

        $csvContent = implode("\n", [
            'fecha,tipo,cuenta,categoria,monto,descripcion',
            '2026-12-10,gasto,Efectivo,Transporte,20000.00,Taxi',
            '2026-12-11,gasto,CuentaInexistente,Transporte,10000.00,Error',
        ]);

        $csvFile = UploadedFile::fake()->createWithContent('bad.csv', $csvContent);

        $this->actingAs($user)
            ->from(route('transactions.import.form'))
            ->post(route('transactions.import'), [
                'csv_file' => $csvFile,
            ])
            ->assertRedirect(route('transactions.import.form'))
            ->assertSessionHas('error');

        $this->assertSame('1000000.00', (string) $account->fresh()->current_balance);
        $this->assertSame(0, $user->transactions()->count());
    }
}
