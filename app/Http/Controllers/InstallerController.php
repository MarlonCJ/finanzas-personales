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

    public function index(Request $request): View|RedirectResponse
    {
        $isPreview = $request->boolean('preview') && Auth::check();

        if ($this->installerService->isInstalled() && ! $isPreview) {
            return redirect()
                ->route(Auth::check() ? 'dashboard' : 'login')
                ->with('status', 'Fynanzia ya está instalado en este equipo.');
        }

        $defaultDataDir = $this->installerService->defaultDataDirectory();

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

    public function pickFolder(Request $request): JsonResponse
    {
        if ($this->installerService->isInstalled() && ! Auth::check()) {
            abort(404);
        }

        $current = $request->string('current_path')->value();
        $selected = $this->installerService->pickNativeFolder($current !== '' ? $current : null);

        if ($selected === null) {
            return response()->json([
                'selected' => false,
                'message' => 'No se seleccionó ninguna carpeta.',
            ]);
        }

        return response()->json([
            'selected' => true,
            'path' => $selected,
        ]);
    }

    public function run(RunInstallerRequest $request): RedirectResponse
    {
        if ($this->installerService->isInstalled()) {
            abort(404);
        }

        $payload = $request->validated();
        $payload['create_desktop_shortcut'] = $request->boolean('create_desktop_shortcut');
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

        $request->session()->put('installer_completed_summary', [
            'user_name' => $user->name,
            'user_email' => $user->email,
            'data_directory' => (string) ($payload['data_directory'] ?? database_path()),
            'desktop_shortcut' => (bool) $payload['create_desktop_shortcut'],
        ]);

        return redirect()->route('installer.complete');
    }

    public function complete(Request $request): View|RedirectResponse
    {
        $summary = $request->session()->get('installer_completed_summary');
        if (! is_array($summary) || ! Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('installer.complete', [
            'summary' => $summary,
        ]);
    }
}
