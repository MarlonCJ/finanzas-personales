<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\AccentColor;
use App\Enums\UiTheme;
use App\Models\User;
use DomainException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use PDO;
use Throwable;

class SystemInstallerService
{
    public function lockFilePath(): string
    {
        return storage_path('app/installed.lock');
    }

    /**
     * Carpeta de datos por defecto dentro del disco principal del sistema (ej. C:\Fynanzia).
     */
    public function defaultDataDirectory(): string
    {
        if (PHP_OS_FAMILY === 'Windows') {
            $drive = rtrim((string) (getenv('SystemDrive') ?: 'C:'), '/\\');

            return $drive.DIRECTORY_SEPARATOR.'Fynanzia';
        }

        $home = rtrim((string) ($_SERVER['HOME'] ?? base_path()), '/\\');

        return $home.DIRECTORY_SEPARATOR.'Fynanzia';
    }

    public function isInstalled(): bool
    {
        if (file_exists($this->lockFilePath())) {
            // Auto-recuperación: si el usuario borró la carpeta de datos SQLite, limpiar el lock
            // para permitir reinstalar sin errores 500.
            if (! app()->runningUnitTests() && config('database.default') === 'sqlite') {
                $dbPath = (string) config('database.connections.sqlite.database', '');
                if ($dbPath !== '' && $dbPath !== ':memory:' && ! file_exists($dbPath)) {
                    @unlink($this->lockFilePath());

                    return false;
                }
            }

            return true;
        }

        // Autodetección: si ya existe una instalación previa en el disco principal (C:\Fynanzia\finanzas.sqlite)
        // con usuarios registrados, reconectar automáticamente sin obligar a reinstalar.
        if (! app()->runningUnitTests()) {
            $defaultSqlite = $this->defaultDataDirectory().DIRECTORY_SEPARATOR.'finanzas.sqlite';
            if (is_file($defaultSqlite) && filesize($defaultSqlite) > 0 && $this->sqliteHasUsers($defaultSqlite)) {
                $envSafePath = str_replace('\\', '/', $defaultSqlite);
                Config::set('database.default', 'sqlite');
                Config::set('database.connections.sqlite.database', $envSafePath);
                DB::purge('sqlite');
                DB::reconnect('sqlite');

                $this->markAsInstalled('sqlite');
                app()->terminating(function () use ($envSafePath): void {
                    $this->updateEnvValues([
                        'APP_NAME' => '"Fynanzia"',
                        'DB_CONNECTION' => 'sqlite',
                        'DB_DATABASE' => '"'.$envSafePath.'"',
                    ]);
                });

                return true;
            }
        }

        return false;
    }

    private function sqliteHasUsers(string $sqlitePath): bool
    {
        try {
            $pdo = new PDO('sqlite:'.$sqlitePath);
            $stmt = $pdo->query("SELECT COUNT(*) FROM users");

            return $stmt !== false && (int) $stmt->fetchColumn() > 0;
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * Verifica requisitos técnicos del entorno (Windows, macOS, Linux).
     *
     * @return array{
     *     all_passed: bool,
     *     items: list<array{label: string, required: string, current: string, passed: bool}>
     * }
     */
    public function checkRequirements(): array
    {
        $items = [
            [
                'label' => 'Versión de PHP',
                'required' => '>= 8.3',
                'current' => PHP_VERSION,
                'passed' => version_compare(PHP_VERSION, '8.3.0', '>='),
            ],
            [
                'label' => 'Extensión PDO',
                'required' => 'Habilitada',
                'current' => extension_loaded('pdo') ? 'Activa' : 'No disponible',
                'passed' => extension_loaded('pdo'),
            ],
            [
                'label' => 'Driver SQLite o MySQL',
                'required' => 'pdo_sqlite o pdo_mysql',
                'current' => implode(', ', array_filter([
                    extension_loaded('pdo_sqlite') ? 'SQLite' : null,
                    extension_loaded('pdo_mysql') ? 'MySQL' : null,
                ])) ?: 'Ninguno',
                'passed' => extension_loaded('pdo_sqlite') || extension_loaded('pdo_mysql'),
            ],
            [
                'label' => 'Extensiones de seguridad y Excel (openssl, mbstring, zip, xml)',
                'required' => 'Todas activas',
                'current' => (extension_loaded('openssl') && extension_loaded('mbstring') && extension_loaded('zip') && extension_loaded('xml'))
                    ? 'Todas activas'
                    : 'Falta alguna extensión',
                'passed' => extension_loaded('openssl') && extension_loaded('mbstring') && extension_loaded('zip') && extension_loaded('xml'),
            ],
            [
                'label' => 'Permisos de escritura en storage/',
                'required' => 'Escribible',
                'current' => is_writable(storage_path()) ? 'Correcto' : 'Sin permisos',
                'passed' => is_writable(storage_path()),
            ],
            [
                'label' => 'Permisos de escritura en bootstrap/cache/',
                'required' => 'Escribible',
                'current' => is_writable(base_path('bootstrap/cache')) ? 'Correcto' : 'Sin permisos',
                'passed' => is_writable(base_path('bootstrap/cache')),
            ],
        ];

        $allPassed = ! in_array(false, array_column($items, 'passed'), true);

        return [
            'all_passed' => $allPassed,
            'items' => $items,
        ];
    }

    /**
     * Prueba la conexión a la base de datos elegida antes de instalar.
     *
     * @param  array<string, mixed>  $dbConfig
     * @return array{ok: bool, message: string}
     */
    public function testDatabaseConnection(array $dbConfig): array
    {
        $driver = (string) ($dbConfig['db_connection'] ?? 'sqlite');

        try {
            if ($driver === 'sqlite') {
                if (! extension_loaded('pdo_sqlite')) {
                    return ['ok' => false, 'message' => 'La extensión pdo_sqlite no está habilitada en PHP.'];
                }
                $pdo = new PDO('sqlite::memory:');
                $pdo->query('SELECT 1');

                return ['ok' => true, 'message' => 'SQLite portable disponible y listo para usar sin configuración externa.'];
            }

            if ($driver === 'mysql') {
                if (! extension_loaded('pdo_mysql')) {
                    return ['ok' => false, 'message' => 'La extensión pdo_mysql no está habilitada en PHP.'];
                }

                $host = (string) ($dbConfig['db_host'] ?? '127.0.0.1');
                $port = (string) ($dbConfig['db_port'] ?? '3306');
                $database = (string) ($dbConfig['db_database'] ?? '');
                $username = (string) ($dbConfig['db_username'] ?? 'root');
                $password = (string) ($dbConfig['db_password'] ?? '');

                $dsn = "mysql:host={$host};port={$port};dbname={$database};charset=utf8mb4";
                $pdo = new PDO($dsn, $username, $password, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_TIMEOUT => 5,
                ]);
                $pdo->query('SELECT 1');

                return ['ok' => true, 'message' => "Conexión exitosa con MySQL ({$database} en {$host}:{$port})."];
            }

            return ['ok' => false, 'message' => 'Motor de base de datos no soportado.'];
        } catch (Throwable $exception) {
            return ['ok' => false, 'message' => 'No se pudo conectar: '.$exception->getMessage()];
        }
    }

    /**
     * Ejecuta la instalación completa: configura BD, corre migraciones, crea usuario, siembra categorías,
     * aplica tema/color, restaura backup opcional y escribe installed.lock.
     *
     * @param  array<string, mixed>  $data
     */
    public function install(
        array $data,
        DefaultCategorySeederService $categorySeeder,
        UserSettingsService $settingsService,
        FullBackupService $fullBackupService,
        bool $writeEnv = true
    ): User {
        $requirements = $this->checkRequirements();
        if (! $requirements['all_passed']) {
            throw new DomainException('No se cumplen todos los requisitos del sistema para continuar.');
        }

        $driver = (string) ($data['db_connection'] ?? 'sqlite');
        $pendingEnvPairs = null;

        if ($writeEnv && ! app()->runningUnitTests()) {
            $pendingEnvPairs = $this->configureRuntimeConnection($driver, $data);

            try {
                Artisan::call('migrate', ['--force' => true]);
            } catch (Throwable $exception) {
                // Si quedó una base SQLite a medio migrar de un intento previo sin usuarios, reiniciar limpiamente
                if ($driver === 'sqlite' && str_contains($exception->getMessage(), 'already exists')) {
                    Artisan::call('migrate:fresh', ['--force' => true]);
                } else {
                    throw $exception;
                }
            }
        }

        $user = DB::transaction(function () use ($data, $categorySeeder, $settingsService): User {
            $user = User::updateOrCreate(
                ['email' => mb_strtolower(trim((string) $data['admin_email']))],
                [
                    'name' => trim((string) $data['admin_name']),
                    'default_currency' => (string) ($data['default_currency'] ?? 'COP'),
                    'password' => (string) $data['admin_password'],
                ]
            );

            $categorySeeder->seedForUser($user);

            $settingsService->updatePreferences($user, [
                'theme' => UiTheme::tryFrom((string) ($data['theme'] ?? 'light')) ?? UiTheme::Light,
                'accent_color' => AccentColor::tryFrom((string) ($data['accent_color'] ?? 'teal')) ?? AccentColor::Teal,
            ]);

            return $user;
        });

        // Restaurar copia de seguridad portátil (.json) si el usuario subió una desde otro PC
        if (isset($data['backup_file']) && $data['backup_file'] instanceof UploadedFile) {
            $rawJson = (string) file_get_contents((string) $data['backup_file']->getRealPath());
            $fullBackupService->restoreFromJson($user, $rawJson);
        }

        $this->markAsInstalled($driver);

        if (! app()->runningUnitTests()) {
            if (! empty($data['create_desktop_shortcut'])) {
                $this->createDesktopShortcut();
            }
            $this->registerWindowsControlPanel();

            // Escribir .env al finalizar la respuesta HTTP para evitar que `php artisan serve`
            // reinicie el worker a mitad del POST /instalar/ejecutar (ERR_CONNECTION_REFUSED).
            if (is_array($pendingEnvPairs) && $pendingEnvPairs !== []) {
                app()->terminating(function () use ($pendingEnvPairs): void {
                    $this->updateEnvValues($pendingEnvPairs);
                });
            }
        }

        return $user;
    }

    /**
     * Ejecuta un script PowerShell de forma segura mediante -EncodedCommand (UTF-16LE Base64)
     * evitando cualquier corrupción de comillas o acentos en Windows.
     */
    private function runPowerShell(string $script, bool $sta = false): string
    {
        $fullScript = "[Console]::OutputEncoding = [System.Text.Encoding]::UTF8;\n".$script;
        $encoded = base64_encode(mb_convert_encoding($fullScript, 'UTF-16LE', 'UTF-8'));
        $staFlag = $sta ? '-STA ' : '';

        return trim((string) shell_exec("powershell -NoProfile {$staFlag}-EncodedCommand {$encoded}"));
    }

    /**
     * Abre el selector nativo de carpetas del sistema operativo siempre al frente (TopMost).
     */
    public function pickNativeFolder(?string $initialDir = null): ?string
    {
        if (PHP_OS_FAMILY === 'Windows') {
            $safeInitial = str_replace("'", "''", (string) ($initialDir ?? ''));
            $selectedPathLine = ($safeInitial !== '' && is_dir($safeInitial))
                ? "\$f.SelectedPath = '{$safeInitial}'"
                : '';

            $psScript = <<<PS
Add-Type -AssemblyName System.Windows.Forms
\$owner = New-Object System.Windows.Forms.Form
\$owner.TopMost = \$true
\$owner.StartPosition = [System.Windows.Forms.FormStartPosition]::CenterScreen
\$f = New-Object System.Windows.Forms.FolderBrowserDialog
\$f.Description = 'Selecciona la carpeta donde deseas guardar tus datos de Fynanzia'
\$f.ShowNewFolderButton = \$true
{$selectedPathLine}
if (\$f.ShowDialog(\$owner) -eq [System.Windows.Forms.DialogResult]::OK) {
    Write-Output \$f.SelectedPath
}
\$owner.Dispose()
PS;

            $output = $this->runPowerShell($psScript, true);

            return $output !== '' ? $output : null;
        }

        if (PHP_OS_FAMILY === 'Darwin') {
            $output = trim((string) shell_exec('osascript -e \'POSIX path of (choose folder with prompt "Selecciona la carpeta para guardar tus datos")\' 2>/dev/null'));

            return $output !== '' ? rtrim($output, '/') : null;
        }

        // Linux (zenity o kdialog)
        $output = trim((string) shell_exec('zenity --file-selection --directory --title="Seleccionar carpeta de datos" 2>/dev/null || kdialog --getexistingdirectory ~ 2>/dev/null'));

        return $output !== '' ? rtrim($output, '/') : null;
    }

    /**
     * Crea un acceso directo en el Escritorio con el ícono oficial de Finanzas Personales.
     */
    public function createDesktopShortcut(): bool
    {
        try {
            $parentDir = dirname(base_path());

            if (PHP_OS_FAMILY === 'Windows') {
                $vbsLauncher = base_path('bin'.DIRECTORY_SEPARATOR.'abrir-windows.vbs');
                $launcher = file_exists($vbsLauncher)
                    ? $vbsLauncher
                    : base_path('instaladores'.DIRECTORY_SEPARATOR.'windows'.DIRECTORY_SEPARATOR.'instalar-windows.bat');

                $iconPath = public_path('icons'.DIRECTORY_SEPARATOR.'app.ico');
                $launcherEsc = str_replace("'", "''", $launcher);
                $workDirEsc = str_replace("'", "''", dirname($launcher));
                $iconEsc = str_replace("'", "''", $iconPath);

                $ps = <<<PS
\$Wsh = New-Object -ComObject WScript.Shell
\$Desktop = [Environment]::GetFolderPath('Desktop')
\$Desktops = @(
    \$Desktop,
    (Join-Path \$env:USERPROFILE 'OneDrive\\Desktop'),
    (Join-Path \$env:USERPROFILE 'OneDrive\\Escritorio')
) | Where-Object { \$_ -and (Test-Path \$_) } | Select-Object -Unique
foreach (\$d in \$Desktops) {
    \$OldLnk = Join-Path \$d 'Finanzas Personales.lnk'
    if (Test-Path \$OldLnk) { Remove-Item \$OldLnk -Force -ErrorAction SilentlyContinue }
}
\$TargetLnk = Join-Path \$Desktop 'Fynanzia.lnk'
if (Test-Path \$TargetLnk) { Remove-Item \$TargetLnk -Force -ErrorAction SilentlyContinue }
\$Shortcut = \$Wsh.CreateShortcut(\$TargetLnk)
\$Shortcut.TargetPath = '{$launcherEsc}'
\$Shortcut.WorkingDirectory = '{$workDirEsc}'
\$Shortcut.IconLocation = '{$iconEsc},0'
\$Shortcut.Description = 'Abrir Fynanzia — Tu dinero, tu control, tu futuro'
\$Shortcut.Save()
Add-Type -TypeDefinition 'using System; using System.Runtime.InteropServices; public static class ShellIconRefresh { [DllImport("shell32.dll")] public static extern void SHChangeNotify(uint wEventId, uint uFlags, IntPtr dwItem1, IntPtr dwItem2); }' -ErrorAction SilentlyContinue
[ShellIconRefresh]::SHChangeNotify(0x08000000, 0x0000, [IntPtr]::Zero, [IntPtr]::Zero)
PS;

                $this->runPowerShell($ps);

                return true;
            }

            $home = (string) ($_SERVER['HOME'] ?? '');
            if ($home === '') {
                return false;
            }

            $desktopDir = $home.'/Desktop';
            if (! is_dir($desktopDir)) {
                return false;
            }

            if (PHP_OS_FAMILY === 'Darwin') {
                $launcher = file_exists($parentDir.'/macOS/Instalar-o-Abrir.command')
                    ? $parentDir.'/macOS/Instalar-o-Abrir.command'
                    : base_path('instaladores/macos/instalar-macos.sh');
                $target = $desktopDir.'/Fynanzia.command';
                file_put_contents($target, "#!/usr/bin/env bash\nexec \"{$launcher}\"\n");
                @chmod($target, 0755);

                return true;
            }

            // Linux .desktop con ícono PNG personalizado
            $launcher = file_exists($parentDir.'/Linux/instalar-o-abrir.sh')
                ? $parentDir.'/Linux/instalar-o-abrir.sh'
                : base_path('instaladores/linux/instalar-linux.sh');
            $iconPng = public_path('icons/icon-192.png');
            $target = $desktopDir.'/Fynanzia.desktop';
            $entry = "[Desktop Entry]\nType=Application\nName=Fynanzia\nExec=bash \"{$launcher}\"\nIcon={$iconPng}\nTerminal=false\nCategories=Office;Finance;\n";
            file_put_contents($target, $entry);
            @chmod($target, 0755);

            return true;
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * Registra la aplicación en "Panel de control -> Programas y características" de Windows (HKCU, sin requerir Admin).
     */
    public function registerWindowsControlPanel(): void
    {
        if (PHP_OS_FAMILY !== 'Windows' || app()->runningUnitTests()) {
            return;
        }

        try {
            $parentDir = dirname(base_path());
            $psUninstaller = base_path('instaladores'.DIRECTORY_SEPARATOR.'windows'.DIRECTORY_SEPARATOR.'desinstalar-windows.ps1');
            $binUninstaller = base_path('bin'.DIRECTORY_SEPARATOR.'desinstalar-windows.bat');
            $localUninstaller = base_path('instaladores'.DIRECTORY_SEPARATOR.'windows'.DIRECTORY_SEPARATOR.'desinstalar-windows.bat');
            $installLocation = file_exists($binUninstaller) ? $parentDir : base_path();
            $iconPath = public_path('icons'.DIRECTORY_SEPARATOR.'app.ico');
            $appVersion = (string) config('fynanzia.version', '1.4.0');

            if (file_exists($psUninstaller)) {
                $uninstallCommand = 'powershell.exe -NoProfile -STA -ExecutionPolicy Bypass -WindowStyle Hidden -File "'.$psUninstaller.'"';
            } else {
                $uninstaller = file_exists($binUninstaller) ? $binUninstaller : $localUninstaller;
                $uninstallCommand = 'cmd.exe /c "'.$uninstaller.'"';
            }

            $installEsc = str_replace("'", "''", $installLocation);
            $uninstallCmdEsc = str_replace("'", "''", $uninstallCommand);
            $iconEsc = str_replace("'", "''", $iconPath.',0');
            $versionEsc = str_replace("'", "''", $appVersion);

            $ps = <<<PS
\$RegPath = 'HKCU:\\Software\\Microsoft\\Windows\\CurrentVersion\\Uninstall\\FinanzasPersonales'
New-Item -Path \$RegPath -Force | Out-Null
Set-ItemProperty -Path \$RegPath -Name 'DisplayName' -Value 'Fynanzia'
Set-ItemProperty -Path \$RegPath -Name 'DisplayVersion' -Value '{$versionEsc}'
Set-ItemProperty -Path \$RegPath -Name 'Publisher' -Value 'PulsoDigitalWeb (pulsodigitalweb.com)'
Set-ItemProperty -Path \$RegPath -Name 'DisplayIcon' -Value '{$iconEsc}'
Set-ItemProperty -Path \$RegPath -Name 'InstallLocation' -Value '{$installEsc}'
Set-ItemProperty -Path \$RegPath -Name 'UninstallString' -Value '{$uninstallCmdEsc}'
Set-ItemProperty -Path \$RegPath -Name 'NoModify' -Value 1 -Type DWord
Set-ItemProperty -Path \$RegPath -Name 'NoRepair' -Value 1 -Type DWord
PS;
            $this->runPowerShell($ps);
        } catch (Throwable) {
            // No bloquear la instalación si el registro estuviera restringido
        }
    }

    /**
     * Elimina la entrada del Panel de control de Windows.
     */
    public function unregisterWindowsControlPanel(): void
    {
        if (PHP_OS_FAMILY !== 'Windows' || app()->runningUnitTests()) {
            return;
        }

        try {
            $ps = <<<'PS'
$RegPath = 'HKCU:\Software\Microsoft\Windows\CurrentVersion\Uninstall\FinanzasPersonales'
if (Test-Path $RegPath) { Remove-Item -Path $RegPath -Recurse -Force }
PS;
            $this->runPowerShell($ps);
        } catch (Throwable) {
        }
    }

    /**
     * Elimina el acceso directo del Escritorio en Windows, macOS o Linux.
     */
    public function removeDesktopShortcut(): void
    {
        if (app()->runningUnitTests()) {
            return;
        }

        try {
            if (PHP_OS_FAMILY === 'Windows') {
                $ps = <<<'PS'
$Desktops = @(
    [Environment]::GetFolderPath('Desktop'),
    [Environment]::GetFolderPath('CommonDesktopDirectory'),
    (Join-Path $env:USERPROFILE 'OneDrive\Desktop'),
    (Join-Path $env:USERPROFILE 'OneDrive\Escritorio')
) | Where-Object { $_ -and (Test-Path $_) } | Select-Object -Unique
foreach ($Desktop in $Desktops) {
    foreach ($name in @('Fynanzia.lnk', 'Finanzas Personales.lnk')) {
        $lnk = Join-Path $Desktop $name
        if (Test-Path $lnk) { Remove-Item $lnk -Force -ErrorAction SilentlyContinue }
    }
}
PS;
                $this->runPowerShell($ps);

                return;
            }

            $home = (string) ($_SERVER['HOME'] ?? '');
            if ($home === '') {
                return;
            }

            @unlink($home.'/Desktop/Finanzas Personales.command');
            @unlink($home.'/Desktop/FinanzasPersonales.desktop');
        } catch (Throwable) {
            // Ignorar si ya fue eliminado manualmente
        }
    }

    /**
     * Desinstala la configuración actual: elimina acceso directo, entrada de Panel de Control, lock y opcionalmente los datos SQLite.
     */
    public function uninstall(bool $deleteLocalDatabase = false): void
    {
        $this->removeDesktopShortcut();
        $this->unregisterWindowsControlPanel();

        if ($deleteLocalDatabase && ! app()->runningUnitTests()) {
            $dirsToDelete = [];

            if (config('database.default') === 'sqlite') {
                $dbPath = (string) config('database.connections.sqlite.database', '');
                DB::disconnect('sqlite');
                if ($dbPath !== '' && $dbPath !== ':memory:' && file_exists($dbPath)) {
                    @unlink($dbPath);
                    $dbDir = dirname($dbPath);
                    $realBase = realpath(base_path()) ?: base_path();
                    $realDbDir = realpath($dbDir) ?: $dbDir;
                    if ($realDbDir !== '' && ! str_starts_with(strtolower($realDbDir), strtolower($realBase))) {
                        $dirsToDelete[] = $realDbDir;
                    }
                }
            }

            $dirsToDelete[] = $this->defaultDataDirectory();
            $dirsToDelete[] = storage_path('app'.DIRECTORY_SEPARATOR.'browser-profile');

            foreach (array_unique($dirsToDelete) as $dir) {
                if (is_string($dir) && $dir !== '' && is_dir($dir)) {
                    $this->deleteDirectoryRecursively($dir);
                }
            }
        }

        @unlink($this->lockFilePath());
    }

    private function deleteDirectoryRecursively(string $directory): void
    {
        try {
            $items = @scandir($directory);
            if ($items === false) {
                return;
            }
            foreach ($items as $item) {
                if ($item === '.' || $item === '..') {
                    continue;
                }
                $path = $directory.DIRECTORY_SEPARATOR.$item;
                if (is_dir($path) && ! is_link($path)) {
                    $this->deleteDirectoryRecursively($path);
                } else {
                    @unlink($path);
                }
            }
            @rmdir($directory);
        } catch (Throwable) {
        }
    }

    public function markAsInstalled(string $driver = 'sqlite'): void
    {
        $dir = dirname($this->lockFilePath());
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        file_put_contents($this->lockFilePath(), json_encode([
            'installed_at' => now()->toIso8601String(),
            'driver' => $driver,
            'php_version' => PHP_VERSION,
            'os' => PHP_OS_FAMILY,
        ], JSON_PRETTY_PRINT));
    }

    /**
     * Configura la conexión de base de datos en tiempo de ejecución y devuelve los valores
     * para persistir en .env una vez enviada la respuesta HTTP.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, string>
     */
    private function configureRuntimeConnection(string $driver, array $data): array
    {
        if ($driver === 'sqlite') {
            $customDir = trim((string) ($data['data_directory'] ?? ''));
            $customDir = preg_replace('/[\r\n\0]+/', '', $customDir) ?? '';

            if ($customDir !== '') {
                if (! is_dir($customDir) && ! @mkdir($customDir, 0755, true) && ! is_dir($customDir)) {
                    throw new DomainException("No se pudo crear la carpeta seleccionada: {$customDir}");
                }
                if (! is_writable($customDir)) {
                    throw new DomainException("La carpeta seleccionada no tiene permisos de escritura: {$customDir}");
                }
                $sqlitePath = rtrim($customDir, '/\\').DIRECTORY_SEPARATOR.'finanzas.sqlite';
            } else {
                $sqlitePath = database_path('database.sqlite');
            }

            if (! file_exists($sqlitePath)) {
                touch($sqlitePath);
            }

            // Usar barras normales (/) en .env para evitar secuencias de escape de Dotenv en Windows (ej. \f)
            $envSafePath = str_replace('\\', '/', $sqlitePath);

            Config::set('database.default', 'sqlite');
            Config::set('database.connections.sqlite.database', $envSafePath);
            DB::purge('sqlite');
            DB::reconnect('sqlite');

            return [
                'APP_NAME' => '"'.str_replace('"', '', trim((string) ($data['app_name'] ?? 'Fynanzia'))).'"',
                'DB_CONNECTION' => 'sqlite',
                'DB_DATABASE' => '"'.str_replace('"', '', $envSafePath).'"',
            ];
        }

        $host = trim((string) ($data['db_host'] ?? '127.0.0.1'));
        $port = trim((string) ($data['db_port'] ?? '3306'));
        $database = trim((string) ($data['db_database'] ?? 'finanzas'));
        $username = trim((string) ($data['db_username'] ?? 'root'));
        $password = (string) ($data['db_password'] ?? '');

        Config::set('database.default', 'mysql');
        Config::set('database.connections.mysql.host', $host);
        Config::set('database.connections.mysql.port', $port);
        Config::set('database.connections.mysql.database', $database);
        Config::set('database.connections.mysql.username', $username);
        Config::set('database.connections.mysql.password', $password);
        DB::purge('mysql');

        return [
            'APP_NAME' => '"'.str_replace('"', '', trim((string) ($data['app_name'] ?? 'Fynanzia'))).'"',
            'DB_CONNECTION' => 'mysql',
            'DB_HOST' => $host,
            'DB_PORT' => $port,
            'DB_DATABASE' => $database,
            'DB_USERNAME' => $username,
            'DB_PASSWORD' => $password !== '' ? '"'.str_replace('"', '\"', $password).'"' : '',
        ];
    }

    /**
     * Actualiza claves en .env sanitizando saltos de línea para prevenir inyección.
     *
     * @param  array<string, string>  $pairs
     */
    private function updateEnvValues(array $pairs): void
    {
        $envPath = base_path('.env');
        if (! file_exists($envPath) && file_exists(base_path('.env.example'))) {
            copy(base_path('.env.example'), $envPath);
        }

        if (! file_exists($envPath) || ! is_writable($envPath)) {
            return;
        }

        $original = (string) file_get_contents($envPath);
        $content = $original;

        foreach ($pairs as $key => $rawValue) {
            $safeValue = preg_replace('/[\r\n]+/', '', $rawValue) ?? '';
            $pattern = "/^#?\s*{$key}=.*$/m";
            $replacement = "{$key}={$safeValue}";

            if (preg_match($pattern, $content) === 1) {
                $content = (string) preg_replace($pattern, str_replace('$', '\$', $replacement), $content, 1);
            } else {
                $content .= PHP_EOL.$replacement;
            }
        }

        if ($content !== $original) {
            file_put_contents($envPath, $content);
        }
    }
}
