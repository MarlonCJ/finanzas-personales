<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\AccentColor;
use App\Enums\UiTheme;
use App\Http\Requests\Installer\RunInstallerRequest;
use App\Services\DefaultCategorySeederService;
use App\Services\FullBackupService;
use App\Services\SystemInstallerService;
use App\Services\UserSettingsService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class InstallerController extends Controller
{
    public function __construct(
        private readonly SystemInstallerService $installerService,
        private readonly DefaultCategorySeederService $categorySeeder,
        private readonly UserSettingsService $settingsService,
        private readonly FullBackupService $fullBackupService
    ) {}

    public function index(Request $request): View
    {
        $isPreview = $request->boolean('preview') && Auth::check();

        if ($this->installerService->isInstalled() && ! $isPreview) {
            abort(404);
        }

        $homeDir = $_SERVER['USERPROFILE'] ?? $_SERVER['HOME'] ?? base_path();
        $defaultDataDir = rtrim((string) $homeDir, '/\\').DIRECTORY_SEPARATOR.'FinanzasPersonalesDatos';

        return view('installer.index', [
            'requirements' => $this->installerService->checkRequirements(),
            'themes' => UiTheme::cases(),
            'accentColors' => AccentColor::cases(),
            'osFamily' => PHP_OS_FAMILY,
            'defaultDataDir' => $defaultDataDir,
            'isPreview' => $isPreview,
        ]);
    }

    public function testDatabase(Request $request): JsonResponse
    {
        if ($this->installerService->isInstalled() && ! Auth::check()) {
            abort(404);
        }

        $result = $this->installerService->testDatabaseConnection($request->only([
            'db_connection',
            'db_host',
            'db_port',
            'db_database',
            'db_username',
            'db_password',
        ]));

        return response()->json($result, $result['ok'] ? 200 : 422);
    }

    public function run(RunInstallerRequest $request): RedirectResponse
    {
        if ($this->installerService->isInstalled()) {
            abort(404);
        }

        $payload = $request->validated();
        if ($request->hasFile('backup_file')) {
            $payload['backup_file'] = $request->file('backup_file');
        }

        try {
            $user = $this->installerService->install(
                $payload,
                $this->categorySeeder,
                $this->settingsService,
                $this->fullBackupService
            );
        } catch (DomainException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()
            ->route('dashboard')
            ->with('status', '¡Instalación completada con éxito! Tu plataforma de Finanzas Personales está lista.');
    }
}
