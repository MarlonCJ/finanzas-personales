<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\AccentColor;
use App\Enums\UiTheme;
use App\Models\User;
use App\Services\SystemInstallerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InstallerTest extends TestCase
{
    use RefreshDatabase;

    private string $lockFile;

    protected function setUp(): void
    {
        parent::setUp();
        $this->lockFile = app(SystemInstallerService::class)->lockFilePath();
        @unlink($this->lockFile);
    }

    protected function tearDown(): void
    {
        @unlink($this->lockFile);
        parent::tearDown();
    }

    public function test_installer_wizard_loads_tests_sqlite_runs_installation_and_locks_itself(): void
    {
        // 1. Carga del wizard cuando no está instalado
        $this->get(route('installer.index'))
            ->assertOk()
            ->assertSee('Asistente Fynanzia');

        // 2. Prueba de conexión SQLite
        $this->postJson(route('installer.test-db'), [
            'db_connection' => 'sqlite',
        ])->assertOk()->assertJson(['ok' => true]);

        // 3. Ejecutar instalación completa
        $this->post(route('installer.run'), [
            'app_name' => 'Mis Finanzas',
            'db_connection' => 'sqlite',
            'admin_name' => 'Laura Martínez',
            'admin_email' => 'laura@example.com',
            'default_currency' => 'COP',
            'admin_password' => 'ClaveSegura123',
            'admin_password_confirmation' => 'ClaveSegura123',
            'theme' => UiTheme::Dark->value,
            'accent_color' => AccentColor::Indigo->value,
            'create_desktop_shortcut' => '1',
        ])->assertRedirect(route('installer.complete'));

        $this->assertAuthenticated();
        $this->assertFileExists($this->lockFile);

        // Verificar pantalla de instalación completada satisfactoriamente
        $this->get(route('installer.complete'))
            ->assertOk()
            ->assertSee('Instalación completada satisfactoriamente');

        $user = User::query()->where('email', 'laura@example.com')->firstOrFail();
        $this->assertGreaterThan(10, $user->categories()->count());
        $this->assertSame(UiTheme::Dark, $user->effectiveSetting()->theme);
        $this->assertSame(AccentColor::Indigo, $user->effectiveSetting()->accent_color);

        // 4. Una vez instalado, /instalar detecta la instalación y redirige a la aplicación sin pedir reinstalar
        $this->get(route('installer.index'))->assertRedirect(route('dashboard'));

        // 5. Pero el usuario autenticado puede abrir vista previa con ?preview=1
        $this->actingAs($user)
            ->get(route('installer.index', ['preview' => 1]))
            ->assertOk()
            ->assertSee('Vista previa');

        // 6. Desinstalar desde /configuracion/desinstalar elimina installed.lock y vuelve a habilitar /instalar
        $this->actingAs($user)
            ->post(route('settings.uninstall'), ['delete_data' => '0'])
            ->assertRedirect(route('installer.index'));

        $this->assertGuest();
        $this->assertFileDoesNotExist($this->lockFile);
        $this->get(route('installer.index'))->assertOk();
    }
}
