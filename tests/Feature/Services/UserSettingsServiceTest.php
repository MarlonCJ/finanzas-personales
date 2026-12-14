<?php

declare(strict_types=1);

namespace Tests\Feature\Services;

use App\Enums\AccentColor;
use App\Enums\UiDensity;
use App\Enums\UiTheme;
use App\Models\User;
use App\Services\UserSettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UserSettingsServiceTest extends TestCase
{
    use RefreshDatabase;

    private UserSettingsService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(UserSettingsService::class);
    }

    public function test_it_updates_ui_preferences_and_onboarding_state(): void
    {
        $user = User::factory()->create();

        $setting = $this->service->updatePreferences($user, [
            'theme' => UiTheme::Dark->value,
            'accent_color' => AccentColor::Indigo->value,
            'density' => UiDensity::Compact->value,
            'sidebar_collapsed' => true,
            'hide_balances' => true,
            'show_decimals' => true,
            'default_landing_route' => 'budgets.index',
        ]);

        $this->assertSame(UiTheme::Dark, $setting->theme);
        $this->assertSame(AccentColor::Indigo, $setting->accent_color);
        $this->assertSame(UiDensity::Compact, $setting->density);
        $this->assertTrue($setting->sidebar_collapsed);
        $this->assertTrue($setting->hide_balances);
        $this->assertTrue($setting->show_decimals);
        $this->assertSame('budgets.index', $setting->default_landing_route);
        $this->assertNull($setting->onboarding_completed_at);

        $completed = $this->service->completeOnboarding($user);
        $this->assertNotNull($completed->onboarding_completed_at);

        $reset = $this->service->resetOnboarding($user);
        $this->assertNull($reset->onboarding_completed_at);
    }

    public function test_it_stores_replaces_and_removes_avatar_on_private_disk(): void
    {
        Storage::fake('local');

        $user = User::factory()->create();
        $first = UploadedFile::fake()->create('avatar1.png', 50, 'image/png');
        $second = UploadedFile::fake()->create('avatar2.png', 50, 'image/png');

        $this->service->updateAvatar($user, $first);
        $firstPath = $user->fresh()->avatar_path;
        $this->assertNotNull($firstPath);
        Storage::disk('local')->assertExists($firstPath);

        $this->service->updateAvatar($user->fresh(), $second);
        $secondPath = $user->fresh()->avatar_path;
        $this->assertNotSame($firstPath, $secondPath);
        Storage::disk('local')->assertMissing($firstPath);
        Storage::disk('local')->assertExists($secondPath);

        $this->service->removeAvatar($user->fresh());
        $this->assertNull($user->fresh()->avatar_path);
        Storage::disk('local')->assertMissing($secondPath);
    }
}
