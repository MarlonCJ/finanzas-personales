<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\CategoryType;
use App\Enums\PlannedEventType;
use App\Http\Requests\Google\CreateDriveBackupRequest;
use App\Http\Requests\Google\RestoreLocalBackupRequest;
use App\Http\Requests\Google\SaveGoogleCredentialsRequest;
use App\Http\Requests\Google\StorePlannedExpenseEventRequest;
use App\Models\PlannedExpenseEvent;
use App\Models\User;
use App\Services\ExcelBackupService;
use App\Services\FullBackupService;
use App\Services\GoogleCalendarService;
use App\Services\GoogleDriveBackupService;
use App\Services\GoogleOAuthService;
use App\Services\LocalAutoBackupService;
use App\Services\SystemInstallerService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class GoogleIntegrationController extends Controller
{
    public function __construct(
        private readonly GoogleOAuthService $oauthService,
        private readonly GoogleCalendarService $calendarService,
        private readonly GoogleDriveBackupService $driveBackupService,
        private readonly ExcelBackupService $excelBackupService,
        private readonly FullBackupService $fullBackupService,
        private readonly LocalAutoBackupService $localAutoBackupService,
        private readonly SystemInstallerService $installerService
    ) {}

    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $this->localAutoBackupService->ensureDailyBackup($user);
        $integration = $user->googleIntegration;
        $userSetting = $user->effectiveSetting();

        $remoteStateBackups = [];
        $remoteError = null;

        if ($request->boolean('buscar_drive') && $integration !== null && $integration->is_connected) {
            try {
                $remoteStateBackups = $this->driveBackupService->listRemoteStateBackups($user);
            } catch (DomainException $exception) {
                $remoteError = $exception->getMessage();
            }
        }

        return view('integrations.index', [
            'integration' => $integration,
            'isConfigured' => $this->oauthService->isConfigured($user),
            'redirectUri' => $this->oauthService->redirectUri(),
            'mobileAccessUrl' => $this->detectMobileAccessUrl($request),
            'localBackupDir' => $this->localAutoBackupService->resolveDirectory($user),
            'defaultLocalBackupDir' => $this->localAutoBackupService->defaultDirectory(),
            'autoBackupEnabled' => (bool) $userSetting->auto_backup_enabled,
            'autoBackupFrequency' => (string) ($userSetting->auto_backup_frequency ?: 'daily'),
            'autoBackupRetention' => (int) ($userSetting->auto_backup_retention ?: 10),
            'backupFrequencyOptions' => \App\Models\UserSetting::backupFrequencyOptions(),
            'nextAutoBackupAt' => $this->localAutoBackupService->nextBackupAt($user),
            'lastLocalBackupAt' => $userSetting->last_local_backup_at,
            'localBackups' => $this->localAutoBackupService->listBackups($user),
            'cloudSyncFolders' => $this->localAutoBackupService->detectCloudSyncFolders(),
            'remoteStateBackups' => $remoteStateBackups,
            'remoteSearchPerformed' => $request->boolean('buscar_drive'),
            'remoteError' => $remoteError,
            'events' => $user->plannedExpenseEvents()
                ->with(['category', 'account'])
                ->orderBy('event_date')
                ->get(),
            'backups' => $user->driveBackups()
                ->latest()
                ->limit(15)
                ->get(),
            'eventTypes' => PlannedEventType::cases(),
            'expenseCategories' => $user->categories()
                ->active()
                ->ofType(CategoryType::Expense)
                ->with('parent')
                ->orderBy('name')
                ->get(),
            'accounts' => $user->accounts()->active()->orderBy('name')->get(),
        ]);
    }

    public function saveCredentials(SaveGoogleCredentialsRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $this->oauthService->saveCredentials($user, $request->validated());

        return redirect()
            ->route('integrations.index')
            ->with('status', 'Credenciales de Google guardadas de forma cifrada. Ya puedes pulsar "Conectar con Google".');
    }

    public function redirect(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $state = Str::random(40);
        $request->session()->put('google_oauth_state', $state);

        try {
            $authUrl = $this->oauthService->buildAuthorizationUrl($state, $user);
        } catch (DomainException $exception) {
            return redirect()
                ->route('integrations.index')
                ->with('error', $exception->getMessage());
        }

        return redirect()->away($authUrl);
    }

    public function callback(Request $request): RedirectResponse
    {
        $expectedState = (string) $request->session()->pull('google_oauth_state', '');
        $receivedState = (string) $request->query('state', '');

        if ($expectedState === '' || $receivedState === '' || ! hash_equals($expectedState, $receivedState)) {
            return redirect()
                ->route('integrations.index')
                ->with('error', 'Validación de seguridad OAuth inválida (state). Intenta conectar nuevamente.');
        }

        if ($request->filled('error')) {
            return redirect()
                ->route('integrations.index')
                ->with('error', 'Autorización cancelada en Google.');
        }

        $code = (string) $request->query('code', '');
        if ($code === '') {
            return redirect()
                ->route('integrations.index')
                ->with('error', 'Google no devolvió un código de autorización.');
        }

        /** @var User $user */
        $user = $request->user();

        try {
            $integration = $this->oauthService->handleCallback($user, $code);
        } catch (DomainException $exception) {
            return redirect()
                ->route('integrations.index')
                ->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('integrations.index')
            ->with('status', 'Cuenta de Google conectada correctamente ('.($integration->google_email ?? 'activa').').');
    }

    public function disconnect(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->oauthService->disconnect($user);

        return redirect()
            ->route('integrations.index')
            ->with('status', 'Cuenta de Google desconectada y tokens revocados.');
    }

    public function storeEvent(StorePlannedExpenseEventRequest $request): RedirectResponse
    {
        Gate::authorize('create', PlannedExpenseEvent::class);

        /** @var User $user */
        $user = $request->user();

        try {
            $event = $this->calendarService->createPlannedEvent($user, $request->validated());
        } catch (DomainException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        $msg = $event->synced_at !== null
            ? 'Evento programado y sincronizado en Google Calendar correctamente.'
            : 'Evento guardado localmente. Conecta Google para sincronizarlo con tu calendario.';

        return redirect()
            ->route('integrations.index')
            ->with('status', $msg);
    }

    public function syncEvent(PlannedExpenseEvent $plannedExpenseEvent): RedirectResponse
    {
        Gate::authorize('delete', $plannedExpenseEvent);

        try {
            $this->calendarService->syncEventToGoogle($plannedExpenseEvent);
        } catch (DomainException $exception) {
            return redirect()
                ->route('integrations.index')
                ->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('integrations.index')
            ->with('status', 'Evento sincronizado en Google Calendar correctamente.');
    }

    public function destroyEvent(PlannedExpenseEvent $plannedExpenseEvent): RedirectResponse
    {
        Gate::authorize('delete', $plannedExpenseEvent);

        $this->calendarService->deletePlannedEvent($plannedExpenseEvent);

        return redirect()
            ->route('integrations.index')
            ->with('status', 'Evento eliminado correctamente.');
    }

    public function uploadBackup(CreateDriveBackupRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $validated = $request->validated();

        try {
            $backup = $this->driveBackupService->uploadExcelBackup(
                $user,
                $validated['date_from'] ?? null,
                $validated['date_to'] ?? null
            );
        } catch (DomainException $exception) {
            return redirect()
                ->route('integrations.index')
                ->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('integrations.index')
            ->with('status', "Backup Excel '{$backup->file_name}' subido a Google Drive correctamente.");
    }

    public function downloadLocalExcel(CreateDriveBackupRequest $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $validated = $request->validated();

        $excel = $this->excelBackupService->generateBackup(
            $user,
            $validated['date_from'] ?? null,
            $validated['date_to'] ?? null
        );

        return response($excel['binary'], 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$excel['fileName'].'"',
            'Content-Length' => (string) $excel['sizeBytes'],
        ]);
    }

    public function downloadStateBackup(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $snapshot = $this->fullBackupService->exportToJson($user);

        return response($snapshot['json'], 200, [
            'Content-Type' => 'application/json; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$snapshot['fileName'].'"',
            'Content-Length' => (string) $snapshot['sizeBytes'],
        ]);
    }

    public function restoreLocalBackup(RestoreLocalBackupRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        /** @var UploadedFile $file */
        $file = $request->file('backup_file');
        $raw = (string) file_get_contents((string) $file->getRealPath());

        try {
            $stats = $this->fullBackupService->restoreFromJson($user, $raw);
        } catch (DomainException $exception) {
            return redirect()
                ->route('integrations.index')
                ->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('dashboard')
            ->with('status', "Estado restaurado correctamente: {$stats['accounts']} cuentas, {$stats['categories']} categorías y {$stats['transactions']} movimientos.");
    }

    public function uploadStateBackup(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        try {
            $backup = $this->driveBackupService->uploadStateBackup($user);
        } catch (DomainException $exception) {
            return redirect()
                ->route('integrations.index')
                ->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('integrations.index')
            ->with('status', "Copia de seguridad completa '{$backup->file_name}' guardada en Google Drive.");
    }

    public function restoreDriveBackup(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'google_file_id' => ['required', 'string', 'regex:/^[A-Za-z0-9_-]{5,180}$/'],
        ]);

        /** @var User $user */
        $user = $request->user();

        try {
            $stats = $this->driveBackupService->restoreFromDriveFileId($user, (string) $validated['google_file_id']);
        } catch (DomainException $exception) {
            return redirect()
                ->route('integrations.index')
                ->with('error', $exception->getMessage());
        }

        $request->session()->forget('show_drive_sync_prompt');

        return redirect()
            ->route('dashboard')
            ->with('status', "Estado restaurado desde Google Drive: {$stats['accounts']} cuentas, {$stats['categories']} categorías y {$stats['transactions']} movimientos.");
    }

    public function downloadDriveBackupFile(Request $request, string $googleFileId): Response|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        try {
            $file = $this->driveBackupService->downloadStateBackupFile($user, $googleFileId);
        } catch (DomainException $exception) {
            return redirect()
                ->route('integrations.index')
                ->with('error', $exception->getMessage());
        }

        return response($file['content'], 200, [
            'Content-Type' => 'application/json; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$file['fileName'].'"',
            'Content-Length' => (string) $file['sizeBytes'],
        ]);
    }

    public function syncLatestFromDrive(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        try {
            $result = $this->driveBackupService->syncLatestFromDrive($user);
        } catch (DomainException $exception) {
            return redirect()
                ->back()
                ->with('error', $exception->getMessage());
        }

        $request->session()->forget('show_drive_sync_prompt');
        $stats = $result['stats'];

        return redirect()
            ->route('dashboard')
            ->with(
                'status',
                "Base de datos sincronizada desde Google Drive ({$result['fileName']}): {$stats['accounts']} cuentas, {$stats['categories']} categorías y {$stats['transactions']} movimientos actualizados."
            );
    }

    public function toggleRemoteSync(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $enabled = $request->boolean('remote_sync_enabled');

        $integration = $user->googleIntegration;
        if ($integration !== null) {
            $integration->update(['remote_sync_enabled' => $enabled]);
        }

        if (! $enabled) {
            $request->session()->forget('show_drive_sync_prompt');
        }

        return redirect()
            ->route('integrations.index')
            ->with('status', $enabled
                ? 'Sincronización remota activada. Al iniciar sesión en PC o móvil te avisaremos para actualizar tu base de datos desde Drive.'
                : 'Alerta automática de sincronización remota desactivada.');
    }

    public function dismissSyncPrompt(Request $request): RedirectResponse
    {
        $request->session()->forget('show_drive_sync_prompt');

        return redirect()->back();
    }

    public function saveLocalBackupSettings(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'auto_backup_enabled' => ['nullable', 'boolean'],
            'auto_backup_frequency' => ['nullable', 'string', 'in:daily,every_3_days,weekly,biweekly,monthly'],
            'auto_backup_retention' => ['nullable', 'integer', 'in:5,10,20,30'],
            'local_backup_directory' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $enabled = $request->boolean('auto_backup_enabled');
            $this->localAutoBackupService->updateSettings(
                $user,
                $enabled,
                $validated['local_backup_directory'] ?? null,
                (string) ($validated['auto_backup_frequency'] ?? 'daily'),
                (int) ($validated['auto_backup_retention'] ?? 10)
            );
        } catch (DomainException $exception) {
            return redirect()
                ->route('integrations.index')
                ->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('integrations.index')
            ->with('status', $enabled
                ? 'Configuración de copias automáticas y manuales guardada correctamente.'
                : 'Modo de copias manuales activado correctamente.');
    }

    public function pickLocalBackupFolder(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $current = $request->string('current_path')->value();
        if ($current === '') {
            $current = $this->localAutoBackupService->resolveDirectory($user);
        }

        $selected = $this->installerService->pickNativeFolder($current);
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

    public function createLocalBackup(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        try {
            $result = $this->localAutoBackupService->createBackup($user, 'manual');
        } catch (DomainException $exception) {
            return redirect()
                ->route('integrations.index')
                ->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('integrations.index')
            ->with('status', "Copia de seguridad guardada: {$result['file_name']} ({$result['transactions_count']} movimientos).");
    }

    public function restoreLocalBackupFromList(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'file_name' => ['required', 'string', 'max:200'],
        ]);

        try {
            $summary = $this->localAutoBackupService->restoreBackupByFilename($user, (string) $validated['file_name']);
        } catch (DomainException $exception) {
            return redirect()
                ->route('integrations.index')
                ->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('integrations.index')
            ->with('status', sprintf(
                'Copia restaurada: %d cuentas, %d categorías, %d movimientos, %d presupuestos y %d metas.',
                $summary['accounts'],
                $summary['categories'],
                $summary['transactions'],
                $summary['budgets'],
                $summary['goals'],
            ));
    }

    public function downloadLocalBackupFile(Request $request, string $fileName): BinaryFileResponse|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        try {
            $path = $this->localAutoBackupService->getBackupFilePath($user, $fileName);
        } catch (DomainException $exception) {
            return redirect()
                ->route('integrations.index')
                ->with('error', $exception->getMessage());
        }

        return response()->download($path, basename($path), [
            'Content-Type' => 'application/json; charset=UTF-8',
        ]);
    }

    public function deleteLocalBackup(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'file_name' => ['required', 'string', 'max:200'],
        ]);

        try {
            $this->localAutoBackupService->deleteBackupByFilename($user, (string) $validated['file_name']);
        } catch (DomainException $exception) {
            return redirect()
                ->route('integrations.index')
                ->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('integrations.index')
            ->with('status', 'Copia de seguridad eliminada correctamente.');
    }

    private function detectMobileAccessUrl(Request $request): string
    {
        $host = $request->getHost();
        $port = $request->getPort();
        $scheme = $request->getScheme();

        if (! in_array($host, ['127.0.0.1', 'localhost', '::1'], true)) {
            return $request->getSchemeAndHttpHost();
        }

        $lanIp = null;
        $hostname = gethostname();
        if (is_string($hostname) && $hostname !== '') {
            $records = @gethostbynamel($hostname);
            if (is_array($records)) {
                foreach ($records as $ip) {
                    if (is_string($ip) && filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false && ! str_starts_with($ip, '127.')) {
                        $lanIp = $ip;
                        break;
                    }
                }
            }
        }

        $targetHost = $lanIp ?? $host;
        $portSuffix = ($port !== null && ! in_array($port, [80, 443], true)) ? ':'.$port : '';

        return "{$scheme}://{$targetHost}{$portSuffix}";
    }
}
