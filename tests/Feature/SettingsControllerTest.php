<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\AccentColor;
use App\Enums\UiDensity;
use App\Enums\UiTheme;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SettingsControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_update_system_settings_and_login_respects_landing_route(): void
    {
        $user = User::factory()->create(['password' => 'Password123']);

        $this->actingAs($user)
            ->get(route('settings.edit'))
            ->assertOk()
            ->assertSee('Configuración del sistema');

        $this->actingAs($user)
            ->put(route('settings.update'), [
                'theme' => UiTheme::Dark->value,
                'accent_color' => AccentColor::Violet->value,
                'density' => UiDensity::Compact->value,
                'sidebar_collapsed' => '1',
                'hide_balances' => '1',
                'show_decimals' => '0',
                'default_landing_route' => 'budgets.index',
            ])
            ->assertRedirect(route('settings.edit'))
            ->assertSessionHas('status');

        $setting = $user->fresh()->setting;
        $this->assertNotNull($setting);
        $this->assertSame(UiTheme::Dark, $setting->theme);
        $this->assertSame(AccentColor::Violet, $setting->accent_color);
        $this->assertTrue($setting->hide_balances);

        // Verificar que al iniciar sesión redirige a la pantalla inicial elegida
        $this->post(route('logout'));
        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'Password123',
        ])->assertRedirect(route('budgets.index'));
    }

    public function test_user_can_upload_view_and_delete_private_avatar(): void
    {
        Storage::fake('local');

        $user = User::factory()->create();
        $avatar = UploadedFile::fake()->create('perfil.png', 80, 'image/png');

        $this->actingAs($user)
            ->post(route('settings.avatar.update'), ['avatar' => $avatar])
            ->assertRedirect(route('settings.edit'));

        $path = $user->fresh()->avatar_path;
        $this->assertNotNull($path);
        Storage::disk('local')->assertExists($path);

        $this->actingAs($user)
            ->get(route('settings.avatar.show'))
            ->assertOk();

        $this->actingAs($user)
            ->delete(route('settings.avatar.destroy'))
            ->assertRedirect(route('settings.edit'));

        $this->assertNull($user->fresh()->avatar_path);
        Storage::disk('local')->assertMissing($path);
    }

    public function test_user_can_complete_and_reset_onboarding_tutorial(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson(route('settings.tutorial.complete'))
            ->assertOk()
            ->assertJson(['completed' => true]);

        $this->assertNotNull($user->fresh()->setting?->onboarding_completed_at);

        $this->actingAs($user)
            ->post(route('settings.tutorial.reset'))
            ->assertRedirect(route('dashboard'));

        $this->assertNull($user->fresh()->setting?->onboarding_completed_at);
    }

    public function test_guests_cannot_access_settings_or_avatar(): void
    {
        $this->get(route('settings.edit'))->assertRedirect(route('login'));
        $this->get(route('settings.avatar.show'))->assertRedirect(route('login'));
    }
}
