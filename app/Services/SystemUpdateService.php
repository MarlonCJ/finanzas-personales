<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use DomainException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Throwable;
use ZipArchive;

class SystemUpdateService
{
    public function __construct(
        private readonly LocalAutoBackupService $localAutoBackupService
    ) {}

    public function currentVersion(): string
    {
        $path = $this->versionFilePath();
        if (is_file($path)) {
            $decoded = json_decode((string) file_get_contents($path), true);
            if (is_array($decoded) && ! empty($decoded['version'])) {
                return (string) $decoded['version'];
            }
        }

        return (string) config('fynanzia.version', '1.2.0');
    }

    /**
     * @return list<array{version: string, installed_at: string, release_notes: string, files_updated: int, backup_file: string|null}>
     */
    public function history(): array
    {
        $path = $this->historyFilePath();
        if (! is_file($path)) {
            return [];
        }

        $decoded = json_decode((string) file_get_contents($path), true);

        return is_array($decoded) ? array_values($decoded) : [];
    }

    /**
     * Valida e importa un paquete oficial de actualización (.zip) descargado desde pulsodigitalweb.com.
     *
     * @return array{version: string, release_notes: string, files_updated: int, backup_file: string|null}
     */
    public function applyUpdatePackage(User $user, UploadedFile $zipFile, ?string $targetBasePath = null): array
    {
        if (! class_exists(ZipArchive::class)) {
            throw new DomainException('La extensión PHP zip no está habilitada en este equipo.');
        }

        $zip = new ZipArchive;
        $opened = $zip->open($zipFile->getRealPath());
        if ($opened !== true) {
            throw new DomainException('No se pudo abrir el archivo .zip de actualización. Verifica que esté completo.');
        }

        try {
            $manifestRaw = $zip->getFromName('fynanzia-update.json');
            if ($manifestRaw === false) {
                throw new DomainException('Paquete no válido: falta el manifiesto oficial fynanzia-update.json descargado de pulsodigitalweb.com.');
            }

            $manifest = json_decode($manifestRaw, true);
            if (! is_array($manifest)) {
                throw new DomainException('El manifiesto fynanzia-update.json está dañado o no es un JSON válido.');
            }

            if (mb_strtolower((string) ($manifest['product'] ?? '')) !== 'fynanzia') {
                throw new DomainException('Este paquete de actualización no corresponde a Fynanzia.');
            }

            $newVersion = trim((string) ($manifest['version'] ?? ''));
            if ($newVersion === '' || ! preg_match('/^\d+\.\d+\.\d+([.-][A-Za-z0-9]+)?$/', $newVersion)) {
                throw new DomainException('La versión indicada en el paquete no tiene un formato válido (ej. 1.3.0).');
            }

            $current = $this->currentVersion();
            if (! version_compare($newVersion, $current, '>')) {
                throw new DomainException("La versión del paquete ({$newVersion}) debe ser superior a la versión instalada actualmente ({$current}).");
            }

            // Validar seguridad de todas las rutas dentro del ZIP antes de escribir nada
            $entriesToExtract = [];
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $entryName = $zip->getNameIndex($i);
                if (! is_string($entryName) || $entryName === '' || $entryName === 'fynanzia-update.json') {
                    continue;
                }

                $normalized = str_replace('\\', '/', $entryName);
                if (str_starts_with($normalized, '/') || str_contains($normalized, '../') || preg_match('/^[A-Za-z]:/', $normalized)) {
                    throw new DomainException("El paquete contiene una ruta no permitida por seguridad: {$entryName}");
                }

                // Si los archivos vienen dentro de una carpeta "files/", quitar ese prefijo
                $relativeTarget = str_starts_with($normalized, 'files/')
                    ? substr($normalized, 6)
                    : $normalized;

                if ($relativeTarget === '' || str_ends_with($relativeTarget, '/')) {
                    continue;
                }

                if ($this->isProtectedPath($relativeTarget)) {
                    continue;
                }

                $entriesToExtract[] = [
                    'zip_name' => $entryName,
                    'relative' => $relativeTarget,
                ];
            }

            // Crear copia de seguridad preventiva automática antes de aplicar cambios
            $backupFile = null;
            try {
                $backup = $this->localAutoBackupService->createBackup($user, 'pre-update-v'.$newVersion);
                $backupFile = $backup['file_name'];
            } catch (Throwable) {
                // Continuar aunque no se pueda crear copia en carpeta externa
            }

            $baseDir = rtrim($targetBasePath ?? base_path(), '/\\');
            $filesUpdated = 0;

            foreach ($entriesToExtract as $item) {
                $content = $zip->getFromName($item['zip_name']);
                if ($content === false) {
                    continue;
                }

                $destPath = $baseDir.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $item['relative']);
                $destDir = dirname($destPath);
                if (! is_dir($destDir) && ! @mkdir($destDir, 0755, true) && ! is_dir($destDir)) {
                    throw new DomainException("No se pudo crear el directorio destino: {$destDir}");
                }

                if (@file_put_contents($destPath, $content) === false) {
                    throw new DomainException("No se pudo actualizar el archivo: {$item['relative']}");
                }

                $filesUpdated++;
            }

            if ($targetBasePath === null && ! app()->runningUnitTests()) {
                try {
                    Artisan::call('migrate', ['--force' => true]);
                    Artisan::call('config:clear');
                    Artisan::call('view:clear');
                    Artisan::call('route:clear');
                } catch (Throwable) {
                    // No fallar si algún caché ya estaba limpio
                }
            }

            $releaseNotes = trim((string) ($manifest['release_notes'] ?? 'Actualización oficial de Fynanzia descargada desde pulsodigitalweb.com.'));

            $record = [
                'version' => $newVersion,
                'installed_at' => now()->toIso8601String(),
                'release_notes' => $releaseNotes,
                'files_updated' => $filesUpdated,
                'backup_file' => $backupFile,
            ];

            $this->persistVersionAndHistory($newVersion, $record);

            return [
                'version' => $newVersion,
                'release_notes' => $releaseNotes,
                'files_updated' => $filesUpdated,
                'backup_file' => $backupFile,
            ];
        } finally {
            $zip->close();
        }
    }

    private function isProtectedPath(string $relative): bool
    {
        $lower = mb_strtolower($relative);

        if ($lower === '.env' || str_starts_with($lower, '.env.')) {
            return true;
        }
        if (str_starts_with($lower, 'storage/')) {
            return true;
        }
        if (str_starts_with($lower, 'database/') && (str_ends_with($lower, '.sqlite') || str_ends_with($lower, '.db'))) {
            return true;
        }

        return false;
    }

    /**
     * @param  array{version: string, installed_at: string, release_notes: string, files_updated: int, backup_file: string|null}  $record
     */
    private function persistVersionAndHistory(string $version, array $record): void
    {
        $privateDir = dirname($this->versionFilePath());
        if (! is_dir($privateDir)) {
            @mkdir($privateDir, 0755, true);
        }

        file_put_contents($this->versionFilePath(), json_encode([
            'version' => $version,
            'updated_at' => now()->toIso8601String(),
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        $history = $this->history();
        array_unshift($history, $record);
        $history = array_slice($history, 0, 20);

        file_put_contents($this->historyFilePath(), json_encode($history, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }

    private function versionFilePath(): string
    {
        return storage_path('app'.DIRECTORY_SEPARATOR.'private'.DIRECTORY_SEPARATOR.'fynanzia-version.json');
    }

    private function historyFilePath(): string
    {
        return storage_path('app'.DIRECTORY_SEPARATOR.'private'.DIRECTORY_SEPARATOR.'fynanzia-update-history.json');
    }
}
