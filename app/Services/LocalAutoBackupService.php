<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use App\Models\UserSetting;
use Carbon\CarbonImmutable;
use DomainException;
use Throwable;

class LocalAutoBackupService
{
    public const MAX_BACKUPS_TO_KEEP = 10;

    public function __construct(
        private readonly FullBackupService $fullBackupService
    ) {}

    public function defaultDirectory(): string
    {
        if (app()->runningUnitTests()) {
            return storage_path('app'.DIRECTORY_SEPARATOR.'private'.DIRECTORY_SEPARATOR.'local-backups');
        }

        if (PHP_OS_FAMILY === 'Windows') {
            $drive = rtrim((string) (getenv('SystemDrive') ?: 'C:'), '/\\');

            return $drive.DIRECTORY_SEPARATOR.'Fynanzia'.DIRECTORY_SEPARATOR.'backups';
        }

        $home = (string) ($_SERVER['HOME'] ?? '');
        if ($home !== '') {
            return rtrim($home, '/\\')
                .DIRECTORY_SEPARATOR.'Fynanzia'
                .DIRECTORY_SEPARATOR.'backups';
        }

        return storage_path('app'.DIRECTORY_SEPARATOR.'private'.DIRECTORY_SEPARATOR.'backups');
    }

    public function resolveDirectory(User $user): string
    {
        $setting = $user->effectiveSetting();
        $custom = trim((string) ($setting->local_backup_directory ?? ''));

        if ($custom !== '') {
            return rtrim($custom, '/\\');
        }

        return $this->defaultDirectory();
    }

    /**
     * Detecta carpetas sincronizadas con la nube ya existentes en el equipo del usuario
     * (OneDrive, Google Drive, Dropbox, iCloud) para configurarlas en 1 clic sin OAuth.
     *
     * @return list<array{label: string, path: string, provider: string}>
     */
    public function detectCloudSyncFolders(): array
    {
        if (app()->runningUnitTests()) {
            return [];
        }

        $home = rtrim((string) ($_SERVER['USERPROFILE'] ?? $_SERVER['HOME'] ?? ''), '/\\');
        if ($home === '') {
            return [];
        }

        $candidates = [
            ['label' => 'OneDrive', 'provider' => 'onedrive', 'base' => (string) ($_SERVER['OneDrive'] ?? $home.DIRECTORY_SEPARATOR.'OneDrive')],
            ['label' => 'Google Drive', 'provider' => 'gdrive', 'base' => $home.DIRECTORY_SEPARATOR.'Google Drive'],
            ['label' => 'Google Drive (Mi unidad)', 'provider' => 'gdrive', 'base' => 'G:'.DIRECTORY_SEPARATOR.'Mi unidad'],
            ['label' => 'Google Drive (My Drive)', 'provider' => 'gdrive', 'base' => 'G:'.DIRECTORY_SEPARATOR.'My Drive'],
            ['label' => 'Dropbox', 'provider' => 'dropbox', 'base' => $home.DIRECTORY_SEPARATOR.'Dropbox'],
            ['label' => 'iCloud Drive', 'provider' => 'icloud', 'base' => $home.DIRECTORY_SEPARATOR.'iCloudDrive'],
        ];

        $found = [];
        $seen = [];

        foreach ($candidates as $candidate) {
            $base = rtrim($candidate['base'], '/\\');
            if ($base === '' || isset($seen[$base]) || ! is_dir($base)) {
                continue;
            }
            $seen[$base] = true;
            $found[] = [
                'label' => $candidate['label'],
                'provider' => $candidate['provider'],
                'path' => $base.DIRECTORY_SEPARATOR.'FinanzasPersonales-Backups',
            ];
        }

        return $found;
    }

    /**
     * Guarda la configuración de respaldo local/carpeta sincronizada, frecuencia y retención.
     */
    public function updateSettings(
        User $user,
        bool $enabled,
        ?string $directory,
        string $frequency = 'daily',
        int $retention = 10
    ): UserSetting {
        $cleanDir = trim((string) $directory);
        $cleanDir = $cleanDir !== '' ? rtrim($cleanDir, '/\\') : null;

        if ($cleanDir !== null) {
            $this->ensureWritableDirectory($cleanDir);
        }

        $allowedFrequencies = array_keys(UserSetting::backupFrequencyOptions());
        if (! in_array($frequency, $allowedFrequencies, true)) {
            $frequency = 'daily';
        }

        $retention = max(3, min(50, $retention));

        $setting = $user->setting()->firstOrCreate(
            ['user_id' => $user->id],
            UserSetting::defaults()
        );

        $setting->update([
            'auto_backup_enabled' => $enabled,
            'auto_backup_frequency' => $frequency,
            'auto_backup_retention' => $retention,
            'local_backup_directory' => $cleanDir,
        ]);

        $user->unsetRelation('setting');

        return $setting->fresh();
    }

    public function intervalHoursForFrequency(?string $frequency): int
    {
        return match ($frequency) {
            'every_3_days' => 72,
            'weekly' => 168,
            'biweekly' => 360,
            'monthly' => 720,
            default => 24,
        };
    }

    public function nextBackupAt(User $user): ?CarbonImmutable
    {
        $setting = $user->effectiveSetting();
        if (! $setting->auto_backup_enabled) {
            return null;
        }

        $hours = $this->intervalHoursForFrequency($setting->auto_backup_frequency);
        if ($setting->last_local_backup_at === null) {
            return CarbonImmutable::now();
        }

        return CarbonImmutable::instance($setting->last_local_backup_at)->addHours($hours);
    }

    /**
     * Crea una copia de seguridad JSON en la carpeta configurada y rota las copias antiguas.
     *
     * @return array{
     *     file_name: string,
     *     full_path: string,
     *     size_bytes: int,
     *     transactions_count: int
     * }
     */
    public function createBackup(User $user, string $prefix = 'copia'): array
    {
        $dir = $this->resolveDirectory($user);
        $this->ensureWritableDirectory($dir);

        $export = $this->fullBackupService->exportToJson($user);
        $timestamp = now()->format('Y-m-d_H-i-s');
        $safePrefix = preg_replace('/[^a-z0-9_-]/i', '', $prefix) ?: 'copia';
        $fileName = "finanzas-{$safePrefix}-{$timestamp}.json";
        $fullPath = $dir.DIRECTORY_SEPARATOR.$fileName;

        $written = @file_put_contents($fullPath, $export['json']);
        if ($written === false) {
            throw new DomainException("No se pudo escribir el archivo de respaldo en: {$dir}");
        }

        $retention = max(3, min(50, (int) ($user->effectiveSetting()->auto_backup_retention ?: self::MAX_BACKUPS_TO_KEEP)));
        $this->pruneOldBackups($dir, $retention);

        $setting = $user->setting()->firstOrCreate(
            ['user_id' => $user->id],
            UserSetting::defaults()
        );
        $setting->forceFill(['last_local_backup_at' => now()])->save();
        $user->unsetRelation('setting');

        return [
            'file_name' => $fileName,
            'full_path' => $fullPath,
            'size_bytes' => $export['sizeBytes'],
            'transactions_count' => $export['transactionsCount'],
        ];
    }

    /**
     * Ejecuta una copia silenciosa automática si está habilitada y se cumplió el intervalo configurado.
     */
    public function ensureDailyBackup(User $user): void
    {
        if (app()->runningUnitTests()) {
            return;
        }

        try {
            $setting = $user->effectiveSetting();
            if (! $setting->auto_backup_enabled) {
                return;
            }

            $hours = $this->intervalHoursForFrequency($setting->auto_backup_frequency);
            $last = $setting->last_local_backup_at;
            if ($last !== null && $last->gt(now()->subHours($hours))) {
                return;
            }

            $this->createBackup($user, 'auto');
        } catch (Throwable) {
            // Nunca interrumpir la navegación por un fallo de disco en copia silenciosa
        }
    }

    /**
     * Lista las copias de seguridad locales más recientes en la carpeta configurada.
     *
     * @return list<array{
     *     file_name: string,
     *     size_bytes: int,
     *     modified_at: CarbonImmutable,
     *     is_auto: bool
     * }>
     */
    public function listBackups(User $user): array
    {
        $dir = $this->resolveDirectory($user);
        if (! is_dir($dir)) {
            return [];
        }

        $files = glob($dir.DIRECTORY_SEPARATOR.'*.json') ?: [];
        $items = [];

        foreach ($files as $filePath) {
            if (! is_file($filePath)) {
                continue;
            }
            $name = basename($filePath);
            $mtime = @filemtime($filePath) ?: time();
            $size = @filesize($filePath) ?: 0;

            $items[] = [
                'file_name' => $name,
                'size_bytes' => (int) $size,
                'modified_at' => CarbonImmutable::createFromTimestamp($mtime, config('app.timezone')),
                'is_auto' => str_contains($name, '-auto-'),
            ];
        }

        usort($items, static fn (array $a, array $b): int => $b['modified_at']->getTimestamp() <=> $a['modified_at']->getTimestamp());

        $retention = max(3, min(50, (int) ($user->effectiveSetting()->auto_backup_retention ?: self::MAX_BACKUPS_TO_KEEP)));

        return array_slice($items, 0, $retention);
    }

    /**
     * Resuelve de forma segura la ruta de un archivo de respaldo dentro de la carpeta del usuario.
     */
    public function getBackupFilePath(User $user, string $fileName): string
    {
        $cleanName = basename($fileName);
        if ($cleanName === '' || $cleanName !== $fileName || ! str_ends_with(mb_strtolower($cleanName), '.json')) {
            throw new DomainException('Nombre de archivo de respaldo no válido.');
        }

        $dir = $this->resolveDirectory($user);
        $fullPath = $dir.DIRECTORY_SEPARATOR.$cleanName;

        if (! is_file($fullPath)) {
            throw new DomainException('El archivo de respaldo seleccionado ya no existe en la carpeta.');
        }

        return $fullPath;
    }

    /**
     * Restaura las finanzas del usuario desde una copia guardada en su carpeta local.
     *
     * @return array{
     *     accounts: int,
     *     categories: int,
     *     transactions: int,
     *     budgets: int,
     *     recurring: int,
     *     goals: int,
     *     events: int
     * }
     */
    public function restoreBackupByFilename(User $user, string $fileName): array
    {
        $fullPath = $this->getBackupFilePath($user, $fileName);
        $json = (string) file_get_contents($fullPath);

        return $this->fullBackupService->restoreFromJson($user, $json);
    }

    /**
     * Elimina de forma segura un archivo de respaldo dentro de la carpeta del usuario.
     */
    public function deleteBackupByFilename(User $user, string $fileName): void
    {
        $fullPath = $this->getBackupFilePath($user, $fileName);

        if (! @unlink($fullPath)) {
            throw new DomainException('No se pudo eliminar el archivo de copia de seguridad.');
        }
    }

    private function ensureWritableDirectory(string $dir): void
    {
        if (! is_dir($dir) && ! @mkdir($dir, 0755, true) && ! is_dir($dir)) {
            throw new DomainException("No se pudo crear la carpeta de respaldos: {$dir}");
        }

        if (! is_writable($dir)) {
            throw new DomainException("No hay permisos de escritura en la carpeta: {$dir}");
        }
    }

    private function pruneOldBackups(string $dir, int $keep = self::MAX_BACKUPS_TO_KEEP): void
    {
        $files = glob($dir.DIRECTORY_SEPARATOR.'finanzas-*.json') ?: [];
        if (count($files) <= $keep) {
            return;
        }

        usort($files, static fn (string $a, string $b): int => (@filemtime($b) ?: 0) <=> (@filemtime($a) ?: 0));

        foreach (array_slice($files, $keep) as $oldFile) {
            @unlink($oldFile);
        }
    }
}
