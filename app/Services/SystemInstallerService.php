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

    public function isInstalled(): bool
    {
        return file_exists($this->lockFilePath());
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

        if ($writeEnv && ! app()->runningUnitTests()) {
            $this->configureRuntimeAndEnv($driver, $data);
            Artisan::call('migrate', ['--force' => true]);
        }

        $user = DB::transaction(function () use ($data, $categorySeeder, $settingsService): User {
            $user = User::create([
                'name' => trim((string) $data['admin_name']),
                'email' => mb_strtolower(trim((string) $data['admin_email'])),
                'default_currency' => (string) ($data['default_currency'] ?? 'COP'),
                'password' => (string) $data['admin_password'],
            ]);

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

        return $user;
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
     * @param  array<string, mixed>  $data
     */
    private function configureRuntimeAndEnv(string $driver, array $data): void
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

            $this->updateEnvValues([
                'APP_NAME' => '"'.str_replace('"', '', trim((string) ($data['app_name'] ?? 'Finanzas Personales'))).'"',
                'DB_CONNECTION' => 'sqlite',
                'DB_DATABASE' => '"'.str_replace('"', '', $sqlitePath).'"',
            ]);

            Config::set('database.default', 'sqlite');
            Config::set('database.connections.sqlite.database', $sqlitePath);
            DB::purge('sqlite');

            return;
        }

        $host = trim((string) ($data['db_host'] ?? '127.0.0.1'));
        $port = trim((string) ($data['db_port'] ?? '3306'));
        $database = trim((string) ($data['db_database'] ?? 'finanzas'));
        $username = trim((string) ($data['db_username'] ?? 'root'));
        $password = (string) ($data['db_password'] ?? '');

        $this->updateEnvValues([
            'APP_NAME' => '"'.str_replace('"', '', trim((string) ($data['app_name'] ?? 'Finanzas Personales'))).'"',
            'DB_CONNECTION' => 'mysql',
            'DB_HOST' => $host,
            'DB_PORT' => $port,
            'DB_DATABASE' => $database,
            'DB_USERNAME' => $username,
            'DB_PASSWORD' => $password !== '' ? '"'.str_replace('"', '\"', $password).'"' : '',
        ]);

        Config::set('database.default', 'mysql');
        Config::set('database.connections.mysql.host', $host);
        Config::set('database.connections.mysql.port', $port);
        Config::set('database.connections.mysql.database', $database);
        Config::set('database.connections.mysql.username', $username);
        Config::set('database.connections.mysql.password', $password);
        DB::purge('mysql');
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

        $content = (string) file_get_contents($envPath);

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

        file_put_contents($envPath, $content);
    }
}
