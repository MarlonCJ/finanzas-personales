<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\DriveBackup;
use App\Models\GoogleIntegration;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\Http;

class GoogleDriveBackupService
{
    private const DRIVE_FILES_URL = 'https://www.googleapis.com/drive/v3/files';

    private const DRIVE_UPLOAD_URL = 'https://www.googleapis.com/upload/drive/v3/files';

    private const XLSX_MIME = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';

    private const JSON_MIME = 'application/json';

    private const FOLDER_MIME = 'application/vnd.google-apps.folder';

    public function __construct(
        private readonly GoogleOAuthService $oauthService,
        private readonly ExcelBackupService $excelBackupService,
        private readonly FullBackupService $fullBackupService
    ) {}

    public function uploadExcelBackup(User $user, ?string $dateFrom = null, ?string $dateTo = null): DriveBackup
    {
        $integration = $this->requireConnectedIntegration($user);
        $accessToken = $this->oauthService->getValidAccessToken($integration);
        $folderId = $this->ensureBackupFolder($integration, $accessToken);
        $excel = $this->excelBackupService->generateBackup($user, $dateFrom, $dateTo);

        $uploaded = $this->multipartUpload(
            $accessToken,
            $folderId,
            $excel['fileName'],
            self::XLSX_MIME,
            $excel['binary'],
            'Respaldo Excel generado por '.config('app.name', 'Finanzas Personales')
        );

        if ($uploaded === null) {
            DriveBackup::create([
                'user_id' => $user->id,
                'file_name' => $excel['fileName'],
                'backup_type' => 'excel',
                'period_from' => $dateFrom,
                'period_to' => $dateTo,
                'transactions_count' => $excel['transactionsCount'],
                'file_size_bytes' => $excel['sizeBytes'],
                'status' => 'failed',
                'error_message' => 'Error al subir el backup Excel a Google Drive.',
            ]);

            throw new DomainException('No se pudo subir el backup Excel a Google Drive.');
        }

        return DriveBackup::create([
            'user_id' => $user->id,
            'file_name' => (string) ($uploaded['name'] ?? $excel['fileName']),
            'backup_type' => 'excel',
            'period_from' => $dateFrom,
            'period_to' => $dateTo,
            'transactions_count' => $excel['transactionsCount'],
            'file_size_bytes' => (int) ($uploaded['size'] ?? $excel['sizeBytes']),
            'google_file_id' => isset($uploaded['id']) ? (string) $uploaded['id'] : null,
            'google_web_view_link' => isset($uploaded['webViewLink']) ? (string) $uploaded['webViewLink'] : null,
            'status' => 'completed',
        ]);
    }

    /**
     * Sube una copia de seguridad completa del estado de la aplicación (.json) a Google Drive.
     */
    public function uploadStateBackup(User $user): DriveBackup
    {
        $integration = $this->requireConnectedIntegration($user);
        $accessToken = $this->oauthService->getValidAccessToken($integration);
        $folderId = $this->ensureBackupFolder($integration, $accessToken);
        $snapshot = $this->fullBackupService->exportToJson($user);

        $uploaded = $this->multipartUpload(
            $accessToken,
            $folderId,
            $snapshot['fileName'],
            self::JSON_MIME,
            $snapshot['json'],
            'Copia de seguridad completa de estado (restaurable en cualquier PC).'
        );

        if ($uploaded === null) {
            throw new DomainException('No se pudo subir la copia de seguridad de estado a Google Drive.');
        }

        $fileId = isset($uploaded['id']) ? (string) $uploaded['id'] : null;
        $integration->update([
            'last_drive_sync_at' => now(),
            'last_drive_file_id' => $fileId,
            'last_drive_modified_time' => now()->toIso8601String(),
        ]);

        return DriveBackup::create([
            'user_id' => $user->id,
            'file_name' => (string) ($uploaded['name'] ?? $snapshot['fileName']),
            'backup_type' => 'state_json',
            'transactions_count' => $snapshot['transactionsCount'],
            'file_size_bytes' => (int) ($uploaded['size'] ?? $snapshot['sizeBytes']),
            'google_file_id' => $fileId,
            'google_web_view_link' => isset($uploaded['webViewLink']) ? (string) $uploaded['webViewLink'] : null,
            'status' => 'completed',
        ]);
    }

    /**
     * Lista las copias de seguridad de estado (.json) existentes en Google Drive
     * (funciona incluso en una instalación nueva en otro PC).
     *
     * @return list<array{id: string, name: string, size: int, modifiedTime: string, webViewLink: ?string}>
     */
    public function listRemoteStateBackups(User $user): array
    {
        $integration = $this->requireConnectedIntegration($user);
        $accessToken = $this->oauthService->getValidAccessToken($integration);
        $folderId = $this->ensureBackupFolder($integration, $accessToken);

        $q = sprintf(
            "'%s' in parents and mimeType = '%s' and trashed = false",
            str_replace("'", "\\'", $folderId),
            self::JSON_MIME
        );

        $response = Http::withToken($accessToken)
            ->timeout(15)
            ->get(self::DRIVE_FILES_URL, [
                'q' => $q,
                'orderBy' => 'modifiedTime desc',
                'pageSize' => 15,
                'fields' => 'files(id,name,size,modifiedTime,webViewLink)',
            ]);

        if (! $response->successful()) {
            throw new DomainException('No se pudieron consultar las copias de seguridad en Google Drive.');
        }

        $files = $response->json('files', []);
        if (! is_array($files)) {
            return [];
        }

        $result = [];
        foreach ($files as $file) {
            if (! is_array($file) || empty($file['id'])) {
                continue;
            }
            $result[] = [
                'id' => (string) $file['id'],
                'name' => (string) ($file['name'] ?? 'backup.json'),
                'size' => (int) ($file['size'] ?? 0),
                'modifiedTime' => (string) ($file['modifiedTime'] ?? ''),
                'webViewLink' => isset($file['webViewLink']) ? (string) $file['webViewLink'] : null,
            ];
        }

        return $result;
    }

    /**
     * Descarga una copia de seguridad (.json) desde Google Drive y restaura todo el estado local.
     *
     * @return array<string, int>
     */
    public function restoreFromDriveFileId(User $user, string $googleFileId, ?string $modifiedTime = null): array
    {
        $downloaded = $this->downloadStateBackupFile($user, $googleFileId);
        $stats = $this->fullBackupService->restoreFromJson($user, $downloaded['content']);

        $integration = $this->requireConnectedIntegration($user);
        $integration->update([
            'last_drive_sync_at' => now(),
            'last_drive_file_id' => $googleFileId,
            'last_drive_modified_time' => $modifiedTime ?? now()->toIso8601String(),
        ]);

        return $stats;
    }

    /**
     * Descarga el contenido crudo de una copia de seguridad (.json) desde Google Drive.
     *
     * @return array{fileName: string, content: string, sizeBytes: int}
     */
    public function downloadStateBackupFile(User $user, string $googleFileId): array
    {
        if (preg_match('/^[A-Za-z0-9_-]{5,180}$/', $googleFileId) !== 1) {
            throw new DomainException('El identificador de archivo de Google Drive no es válido.');
        }

        $integration = $this->requireConnectedIntegration($user);
        $accessToken = $this->oauthService->getValidAccessToken($integration);

        $metaResponse = Http::withToken($accessToken)
            ->timeout(15)
            ->get(self::DRIVE_FILES_URL.'/'.urlencode($googleFileId), [
                'fields' => 'id,name,size,modifiedTime',
            ]);

        $fileName = 'respaldo-finanzas-drive.json';
        if ($metaResponse->successful() && is_string($metaResponse->json('name'))) {
            $sanitized = preg_replace('/[^A-Za-z0-9._-]/', '_', (string) $metaResponse->json('name'));
            if (is_string($sanitized) && $sanitized !== '') {
                $fileName = str_ends_with(strtolower($sanitized), '.json') ? $sanitized : $sanitized.'.json';
            }
        }

        $response = Http::withToken($accessToken)
            ->timeout(30)
            ->get(self::DRIVE_FILES_URL.'/'.urlencode($googleFileId), [
                'alt' => 'media',
            ]);

        if (! $response->successful()) {
            throw new DomainException('No se pudo descargar la copia de seguridad desde Google Drive.');
        }

        $content = $response->body();

        return [
            'fileName' => $fileName,
            'content' => $content,
            'sizeBytes' => strlen($content),
        ];
    }

    /**
     * Busca la copia de seguridad más reciente en Google Drive y actualiza toda la base de datos local.
     *
     * @return array{fileName: string, modifiedTime: string, stats: array<string, int>}
     */
    public function syncLatestFromDrive(User $user): array
    {
        $remoteFiles = $this->listRemoteStateBackups($user);
        if ($remoteFiles === []) {
            throw new DomainException('No hay copias de seguridad guardadas en tu Google Drive todavía. Guarda una copia primero desde tu otro dispositivo.');
        }

        $latest = $remoteFiles[0];
        $stats = $this->restoreFromDriveFileId($user, $latest['id'], $latest['modifiedTime'] ?: null);

        return [
            'fileName' => $latest['name'],
            'modifiedTime' => $latest['modifiedTime'],
            'stats' => $stats,
        ];
    }

    private function requireConnectedIntegration(User $user): GoogleIntegration
    {
        $integration = GoogleIntegration::query()->where('user_id', $user->id)->first();
        if ($integration === null || ! $integration->is_connected) {
            throw new DomainException('Debes conectar tu cuenta de Google primero.');
        }

        return $integration;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function multipartUpload(
        string $accessToken,
        string $folderId,
        string $fileName,
        string $mimeType,
        string $content,
        string $description
    ): ?array {
        $metadata = json_encode([
            'name' => $fileName,
            'parents' => [$folderId],
            'description' => $description,
        ], JSON_THROW_ON_ERROR);

        $boundary = 'finanzas_drive_'.bin2hex(random_bytes(8));
        $body = "--{$boundary}\r\n"
            ."Content-Type: application/json; charset=UTF-8\r\n\r\n"
            ."{$metadata}\r\n"
            ."--{$boundary}\r\n"
            ."Content-Type: {$mimeType}\r\n\r\n"
            ."{$content}\r\n"
            ."--{$boundary}--";

        $response = Http::withToken($accessToken)
            ->withBody($body, "multipart/related; boundary={$boundary}")
            ->timeout(30)
            ->post(self::DRIVE_UPLOAD_URL.'?uploadType=multipart&fields=id,name,webViewLink,size');

        if (! $response->successful()) {
            return null;
        }

        /** @var array<string, mixed> $json */
        $json = $response->json();

        return $json;
    }

    private function ensureBackupFolder(GoogleIntegration $integration, string $accessToken): string
    {
        if (! empty($integration->drive_folder_id)) {
            return (string) $integration->drive_folder_id;
        }

        $folderName = $integration->drive_folder_name ?: 'Finanzas Personales Backups';

        // 1. Buscar si la carpeta ya existe en Google Drive (útil al instalar en otro PC)
        $searchQuery = sprintf(
            "mimeType = '%s' and name = '%s' and trashed = false",
            self::FOLDER_MIME,
            str_replace("'", "\\'", $folderName)
        );

        $search = Http::withToken($accessToken)
            ->timeout(15)
            ->get(self::DRIVE_FILES_URL, [
                'q' => $searchQuery,
                'pageSize' => 1,
                'fields' => 'files(id)',
            ]);

        if ($search->successful() && ! empty($search->json('files.0.id'))) {
            $existingId = (string) $search->json('files.0.id');
            $integration->update(['drive_folder_id' => $existingId]);

            return $existingId;
        }

        // 2. Si no existe, crearla
        $response = Http::withToken($accessToken)
            ->timeout(15)
            ->post(self::DRIVE_FILES_URL.'?fields=id', [
                'name' => $folderName,
                'mimeType' => self::FOLDER_MIME,
            ]);

        if (! $response->successful() || empty($response['id'])) {
            throw new DomainException('No se pudo crear la carpeta de backups en Google Drive.');
        }

        $folderId = (string) $response['id'];
        $integration->update(['drive_folder_id' => $folderId]);

        return $folderId;
    }
}
