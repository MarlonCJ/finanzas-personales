<?php

declare(strict_types=1);

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\ProfileController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\BudgetController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GoogleIntegrationController;
use App\Http\Controllers\InstallerController;
use App\Http\Controllers\PaymentCommitmentController;
use App\Http\Controllers\RecurringTransactionController;
use App\Http\Controllers\SavingsGoalController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\SystemUpdateController;
use App\Http\Controllers\TransactionController;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/instalar', [InstallerController::class, 'index'])->name('installer.index');
Route::post('/instalar/probar-bd', [InstallerController::class, 'testDatabase'])->name('installer.test-db');
Route::post('/instalar/seleccionar-carpeta', [InstallerController::class, 'pickFolder'])->name('installer.pick-folder');
Route::post('/instalar/ejecutar', [InstallerController::class, 'run'])->name('installer.run');
Route::get('/instalar/completado', [InstallerController::class, 'complete'])->name('installer.complete');

Route::get('/', function (\App\Services\SystemInstallerService $installer): RedirectResponse {
    if (! app()->runningUnitTests() && ! $installer->isInstalled()) {
        return redirect()->route('installer.index');
    }

    return Auth::check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
})->name('home');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');

    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store'])->name('register.store');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/graficos', [AnalyticsController::class, 'index'])->name('analytics.index');

    Route::get('/movimientos/exportar', [TransactionController::class, 'export'])->name('transactions.export');
    Route::get('/movimientos/importar', [TransactionController::class, 'importForm'])->name('transactions.import.form');
    Route::post('/movimientos/importar', [TransactionController::class, 'import'])->name('transactions.import');
    Route::get('/movimientos/plantilla-csv', [TransactionController::class, 'template'])->name('transactions.template');
    Route::get('/movimientos/{transaction}/comprobante', [TransactionController::class, 'attachment'])->name('transactions.attachment');

    Route::resource('movimientos', TransactionController::class)
        ->except(['show'])
        ->parameters(['movimientos' => 'transaction'])
        ->names('transactions');

    Route::post('/presupuestos/copiar-mes-anterior', [BudgetController::class, 'copyPrevious'])
        ->name('budgets.copy-previous');

    Route::resource('presupuestos', BudgetController::class)
        ->except(['show'])
        ->parameters(['presupuestos' => 'budget'])
        ->names('budgets');

    Route::post('/recurrentes/{recurringTransaction}/ejecutar', [RecurringTransactionController::class, 'execute'])
        ->name('recurring.execute');
    Route::patch('/recurrentes/{recurringTransaction}/estado', [RecurringTransactionController::class, 'toggle'])
        ->name('recurring.toggle');

    Route::resource('recurrentes', RecurringTransactionController::class)
        ->except(['show'])
        ->parameters(['recurrentes' => 'recurringTransaction'])
        ->names('recurring');

    Route::get('/compromisos', [PaymentCommitmentController::class, 'index'])
        ->name('commitments.index');
    Route::post('/compromisos', [PaymentCommitmentController::class, 'store'])
        ->name('commitments.store');
    Route::post('/compromisos/procesar-automaticos', [PaymentCommitmentController::class, 'processDue'])
        ->name('commitments.process-due');
    Route::get('/compromisos/{paymentCommitment}/editar', [PaymentCommitmentController::class, 'edit'])
        ->name('commitments.edit');
    Route::put('/compromisos/{paymentCommitment}', [PaymentCommitmentController::class, 'update'])
        ->name('commitments.update');
    Route::delete('/compromisos/{paymentCommitment}', [PaymentCommitmentController::class, 'destroy'])
        ->name('commitments.destroy');
    Route::post('/compromisos/{paymentCommitment}/pagar', [PaymentCommitmentController::class, 'pay'])
        ->name('commitments.pay');
    Route::patch('/compromisos/{paymentCommitment}/estado', [PaymentCommitmentController::class, 'toggleStatus'])
        ->name('commitments.toggle-status');
    Route::patch('/compromisos/{paymentCommitment}/autopago', [PaymentCommitmentController::class, 'toggleAutoPay'])
        ->name('commitments.toggle-autopay');

    Route::post('/metas/{savingsGoal}/aportar', [SavingsGoalController::class, 'contribute'])
        ->name('goals.contribute');
    Route::post('/metas/{savingsGoal}/retirar', [SavingsGoalController::class, 'withdraw'])
        ->name('goals.withdraw');

    Route::resource('metas', SavingsGoalController::class)
        ->except(['show'])
        ->parameters(['metas' => 'savingsGoal'])
        ->names('goals');

    Route::resource('cuentas', AccountController::class)
        ->except(['show'])
        ->parameters(['cuentas' => 'account'])
        ->names('accounts');

    Route::resource('categorias', CategoryController::class)
        ->except(['show'])
        ->parameters(['categorias' => 'category'])
        ->names('categories');

    Route::get('/integraciones', [GoogleIntegrationController::class, 'index'])->name('integrations.index');
    Route::post('/integraciones/google/credenciales', [GoogleIntegrationController::class, 'saveCredentials'])->name('integrations.google.credentials');
    Route::get('/integraciones/google/conectar', [GoogleIntegrationController::class, 'redirect'])->name('integrations.google.connect');
    Route::get('/integraciones/google/callback', [GoogleIntegrationController::class, 'callback'])->name('integrations.google.callback');
    Route::post('/integraciones/google/desconectar', [GoogleIntegrationController::class, 'disconnect'])->name('integrations.google.disconnect');
    Route::post('/integraciones/eventos', [GoogleIntegrationController::class, 'storeEvent'])->name('integrations.events.store');
    Route::post('/integraciones/eventos/{plannedExpenseEvent}/sincronizar', [GoogleIntegrationController::class, 'syncEvent'])->name('integrations.events.sync');
    Route::delete('/integraciones/eventos/{plannedExpenseEvent}', [GoogleIntegrationController::class, 'destroyEvent'])->name('integrations.events.destroy');
    Route::post('/integraciones/backups/drive', [GoogleIntegrationController::class, 'uploadBackup'])->name('integrations.backups.drive');
    Route::post('/integraciones/backups/excel', [GoogleIntegrationController::class, 'downloadLocalExcel'])->name('integrations.backups.excel');
    Route::post('/integraciones/respaldo-estado/descargar', [GoogleIntegrationController::class, 'downloadStateBackup'])->name('integrations.state.download');
    Route::post('/integraciones/respaldo-estado/restaurar-local', [GoogleIntegrationController::class, 'restoreLocalBackup'])->name('integrations.state.restore-local');
    Route::post('/integraciones/respaldo-estado/subir-drive', [GoogleIntegrationController::class, 'uploadStateBackup'])->name('integrations.state.upload-drive');
    Route::post('/integraciones/respaldo-estado/restaurar-drive', [GoogleIntegrationController::class, 'restoreDriveBackup'])->name('integrations.state.restore-drive');
    Route::get('/integraciones/respaldo-estado/descargar-drive/{googleFileId}', [GoogleIntegrationController::class, 'downloadDriveBackupFile'])->name('integrations.state.download-drive');
    Route::post('/integraciones/sincronizacion/actualizar-desde-drive', [GoogleIntegrationController::class, 'syncLatestFromDrive'])->name('integrations.sync.pull-latest');
    Route::post('/integraciones/sincronizacion/preferencias', [GoogleIntegrationController::class, 'toggleRemoteSync'])->name('integrations.sync.toggle');
    Route::post('/integraciones/sincronizacion/descartar-alerta', [GoogleIntegrationController::class, 'dismissSyncPrompt'])->name('integrations.sync.dismiss-prompt');
    Route::post('/integraciones/copias-locales/configurar', [GoogleIntegrationController::class, 'saveLocalBackupSettings'])->name('integrations.local-backup.settings');
    Route::post('/integraciones/copias-locales/seleccionar-carpeta', [GoogleIntegrationController::class, 'pickLocalBackupFolder'])->name('integrations.local-backup.pick-folder');
    Route::post('/integraciones/copias-locales/crear', [GoogleIntegrationController::class, 'createLocalBackup'])->name('integrations.local-backup.create');
    Route::post('/integraciones/copias-locales/restaurar', [GoogleIntegrationController::class, 'restoreLocalBackupFromList'])->name('integrations.local-backup.restore');
    Route::delete('/integraciones/copias-locales/eliminar', [GoogleIntegrationController::class, 'deleteLocalBackup'])->name('integrations.local-backup.destroy');
    Route::get('/integraciones/copias-locales/descargar/{fileName}', [GoogleIntegrationController::class, 'downloadLocalBackupFile'])->name('integrations.local-backup.download');

    Route::get('/actualizaciones', [SystemUpdateController::class, 'index'])->name('updates.index');
    Route::post('/actualizaciones/importar', [SystemUpdateController::class, 'import'])->name('updates.import');

    Route::get('/configuracion', [SettingsController::class, 'edit'])->name('settings.edit');
    Route::put('/configuracion', [SettingsController::class, 'update'])->name('settings.update');
    Route::get('/configuracion/avatar', [SettingsController::class, 'avatar'])->name('settings.avatar.show');
    Route::post('/configuracion/avatar', [SettingsController::class, 'updateAvatar'])->name('settings.avatar.update');
    Route::delete('/configuracion/avatar', [SettingsController::class, 'destroyAvatar'])->name('settings.avatar.destroy');
    Route::post('/configuracion/tutorial/completar', [SettingsController::class, 'completeTutorial'])->name('settings.tutorial.complete');
    Route::post('/configuracion/tutorial/reiniciar', [SettingsController::class, 'resetTutorial'])->name('settings.tutorial.reset');
    Route::post('/configuracion/cuentas-usuario', [SettingsController::class, 'createUserAccount'])->name('settings.users.store');
    Route::post('/configuracion/desinstalar', [SettingsController::class, 'uninstall'])->name('settings.uninstall');

    Route::get('/perfil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/perfil', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/perfil/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');
});
