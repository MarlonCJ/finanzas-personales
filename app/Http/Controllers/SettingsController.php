<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\AccentColor;
use App\Enums\UiDensity;
use App\Enums\UiTheme;
use App\Http\Requests\Settings\UpdateAvatarRequest;
use App\Http\Requests\Settings\UpdateSettingsRequest;
use App\Models\User;
use App\Models\UserSetting;
use App\Services\SystemInstallerService;
use App\Services\UserAccountService;
use App\Services\UserSettingsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SettingsController extends Controller
{
    public function __construct(
        private readonly UserSettingsService $settingsService,
        private readonly UserAccountService $userAccountService
    ) {}

    public function edit(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $setting = $this->settingsService->getOrCreate($user);

        return view('settings.index', [
            'user' => $user,
            'setting' => $setting,
            'themes' => UiTheme::cases(),
            'accentColors' => AccentColor::cases(),
            'densities' => UiDensity::cases(),
            'landingRoutes' => UserSetting::landingRouteOptions(),
            'userAccounts' => $this->userAccountService->listAccounts(),
        ]);
    }

    public function createUserAccount(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'new_user_name' => ['required', 'string', 'max:120'],
            'new_user_email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users', 'email')],
            'new_user_currency' => ['required', Rule::in(['COP', 'USD', 'EUR'])],
            'new_user_password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ], [
            'new_user_name.required' => 'Ingresa el nombre del nuevo usuario.',
            'new_user_email.required' => 'Ingresa el correo del nuevo usuario.',
            'new_user_email.unique' => 'Ya existe una cuenta registrada con ese correo electrónico.',
            'new_user_password.required' => 'Crea una contraseña de acceso.',
            'new_user_password.confirmed' => 'Las dos contraseñas no coinciden.',
        ]);

        $created = $this->userAccountService->createAccount([
            'name' => (string) $validated['new_user_name'],
            'email' => (string) $validated['new_user_email'],
            'default_currency' => (string) $validated['new_user_currency'],
            'password' => (string) $validated['new_user_password'],
        ]);

        return redirect()
            ->route('settings.edit')
            ->with('status', "Cuenta de usuario creada para {$created->name} ({$created->email}). Ya puede iniciar sesión con sus credenciales.");
    }

    public function update(UpdateSettingsRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $validated = $request->validated();

        $validated['sidebar_collapsed'] = $request->boolean('sidebar_collapsed');
        $validated['hide_balances'] = $request->boolean('hide_balances');
        $validated['show_decimals'] = $request->boolean('show_decimals');
        $validated['sound_effects_enabled'] = $request->boolean('sound_effects_enabled', true);

        $this->settingsService->updatePreferences($user, $validated);

        return redirect()
            ->route('settings.edit')
            ->with('status', 'Configuración del sistema guardada correctamente.');
    }

    public function updateAvatar(UpdateAvatarRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        /** @var UploadedFile $file */
        $file = $request->file('avatar');

        $this->settingsService->updateAvatar($user, $file);

        return redirect()
            ->route('settings.edit')
            ->with('status', 'Imagen de usuario actualizada correctamente.');
    }

    public function destroyAvatar(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $this->settingsService->removeAvatar($user);

        return redirect()
            ->route('settings.edit')
            ->with('status', 'Imagen de usuario eliminada.');
    }

    public function avatar(Request $request): StreamedResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($user->avatar_path === null || ! Storage::disk('local')->exists($user->avatar_path)) {
            abort(404);
        }

        return Storage::disk('local')->response($user->avatar_path);
    }

    public function completeTutorial(Request $request): JsonResponse|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $this->settingsService->completeOnboarding($user);

        if ($request->expectsJson()) {
            return response()->json(['completed' => true]);
        }

        return back()->with('status', 'Tutorial de inicio marcado como completado.');
    }

    public function resetTutorial(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $this->settingsService->resetOnboarding($user);

        return redirect()
            ->route('dashboard')
            ->with('status', 'Tutorial de inicio reiniciado. Puedes seguir la guía paso a paso.');
    }

    public function uninstall(Request $request, SystemInstallerService $installerService): RedirectResponse
    {
        $deleteData = $request->boolean('delete_data');

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        $installerService->uninstall($deleteData);

        return redirect()
            ->route('installer.index')
            ->with('status', 'La aplicación fue desinstalada/restablecida correctamente. Puedes cerrar esta ventana o volver a instalar cuando quieras.');
    }
}
