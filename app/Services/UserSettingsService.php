<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\AccentColor;
use App\Enums\UiDensity;
use App\Enums\UiTheme;
use App\Models\User;
use App\Models\UserSetting;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class UserSettingsService
{
    public function getOrCreate(User $user): UserSetting
    {
        return UserSetting::firstOrCreate(
            ['user_id' => $user->id],
            [
                'theme' => UiTheme::Light,
                'accent_color' => AccentColor::Teal,
                'density' => UiDensity::Comfortable,
                'sidebar_collapsed' => false,
                'hide_balances' => false,
                'show_decimals' => false,
                'default_landing_route' => 'dashboard',
            ]
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updatePreferences(User $user, array $data): UserSetting
    {
        return DB::transaction(function () use ($user, $data): UserSetting {
            $setting = $this->getOrCreate($user);

            $setting->update([
                'theme' => isset($data['theme']) && $data['theme'] instanceof UiTheme
                    ? $data['theme']
                    : UiTheme::from((string) ($data['theme'] ?? $setting->theme->value)),
                'accent_color' => isset($data['accent_color']) && $data['accent_color'] instanceof AccentColor
                    ? $data['accent_color']
                    : AccentColor::from((string) ($data['accent_color'] ?? $setting->accent_color->value)),
                'density' => isset($data['density']) && $data['density'] instanceof UiDensity
                    ? $data['density']
                    : UiDensity::from((string) ($data['density'] ?? $setting->density->value)),
                'sidebar_collapsed' => (bool) ($data['sidebar_collapsed'] ?? false),
                'hide_balances' => (bool) ($data['hide_balances'] ?? false),
                'show_decimals' => (bool) ($data['show_decimals'] ?? false),
                'default_landing_route' => (string) ($data['default_landing_route'] ?? 'dashboard'),
            ]);

            return $setting->refresh();
        });
    }

    public function updateAvatar(User $user, UploadedFile $file): User
    {
        return DB::transaction(function () use ($user, $file): User {
            $oldPath = $user->avatar_path;
            $newPath = $file->store('avatars/'.$user->id, 'local');

            $user->update(['avatar_path' => $newPath]);

            if ($oldPath !== null && $oldPath !== $newPath) {
                Storage::disk('local')->delete($oldPath);
            }

            return $user->refresh();
        });
    }

    public function removeAvatar(User $user): User
    {
        return DB::transaction(function () use ($user): User {
            $oldPath = $user->avatar_path;

            $user->update(['avatar_path' => null]);

            if ($oldPath !== null) {
                Storage::disk('local')->delete($oldPath);
            }

            return $user->refresh();
        });
    }

    public function completeOnboarding(User $user): UserSetting
    {
        $setting = $this->getOrCreate($user);
        if ($setting->onboarding_completed_at === null) {
            $setting->update(['onboarding_completed_at' => now()]);
        }

        return $setting->refresh();
    }

    public function resetOnboarding(User $user): UserSetting
    {
        $setting = $this->getOrCreate($user);
        $setting->update(['onboarding_completed_at' => null]);

        return $setting->refresh();
    }
}
