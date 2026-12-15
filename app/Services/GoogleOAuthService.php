<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\GoogleIntegration;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\Http;

class GoogleOAuthService
{
    private const AUTH_URL = 'https://accounts.google.com/o/oauth2/v2/auth';

    private const TOKEN_URL = 'https://oauth2.googleapis.com/token';

    private const USERINFO_URL = 'https://www.googleapis.com/oauth2/v2/userinfo';

    private const REVOKE_URL = 'https://oauth2.googleapis.com/revoke';

    public function isConfigured(?User $user = null): bool
    {
        $integration = $user !== null
            ? GoogleIntegration::query()->where('user_id', $user->id)->first()
            : null;
        $creds = $this->resolveCredentials($integration);

        return $creds['client_id'] !== '' && $creds['client_secret'] !== '';
    }

    public function redirectUri(): string
    {
        return route('integrations.google.callback');
    }

    /**
     * Guarda las credenciales OAuth cifradas en base de datos desde el panel web.
     *
     * @param  array<string, mixed>  $data
     */
    public function saveCredentials(User $user, array $data): GoogleIntegration
    {
        $existing = GoogleIntegration::query()->where('user_id', $user->id)->first();
        $newFolderName = trim((string) $data['drive_folder_name']);
        $folderChanged = $existing !== null && $existing->drive_folder_name !== $newFolderName;

        $payload = [
            'custom_client_id' => trim((string) $data['client_id']),
            'drive_folder_name' => $newFolderName,
            'calendar_id' => trim((string) $data['calendar_id']),
        ];

        if (! empty($data['client_secret'])) {
            $payload['custom_client_secret'] = trim((string) $data['client_secret']);
        }

        if ($folderChanged) {
            $payload['drive_folder_id'] = null;
        }

        return GoogleIntegration::updateOrCreate(
            ['user_id' => $user->id],
            $payload
        );
    }

    public function buildAuthorizationUrl(string $state, ?User $user = null): string
    {
        $integration = $user !== null
            ? GoogleIntegration::query()->where('user_id', $user->id)->first()
            : null;
        $creds = $this->resolveCredentials($integration);

        if ($creds['client_id'] === '' || $creds['client_secret'] === '') {
            throw new DomainException(
                'Primero guarda tu Google Client ID y Client Secret en el panel de configuración.'
            );
        }

        /** @var list<string> $scopes */
        $scopes = config('services.google.scopes', []);

        $query = http_build_query([
            'client_id' => $creds['client_id'],
            'redirect_uri' => $this->redirectUri(),
            'response_type' => 'code',
            'scope' => implode(' ', $scopes),
            'access_type' => 'offline',
            'prompt' => 'consent',
            'include_granted_scopes' => 'true',
            'state' => $state,
        ]);

        return self::AUTH_URL.'?'.$query;
    }

    public function handleCallback(User $user, string $code): GoogleIntegration
    {
        $existing = GoogleIntegration::query()->where('user_id', $user->id)->first();
        $creds = $this->resolveCredentials($existing);

        if ($creds['client_id'] === '' || $creds['client_secret'] === '') {
            throw new DomainException('Credenciales de Google OAuth no configuradas.');
        }

        $tokenResponse = Http::asForm()
            ->timeout(15)
            ->post(self::TOKEN_URL, [
                'code' => $code,
                'client_id' => $creds['client_id'],
                'client_secret' => $creds['client_secret'],
                'redirect_uri' => $this->redirectUri(),
                'grant_type' => 'authorization_code',
            ]);

        if (! $tokenResponse->successful()) {
            throw new DomainException('Google rechazó el código de autorización. Verifica tu Client ID, Client Secret y la URI autorizada.');
        }

        /** @var array<string, mixed> $tokenData */
        $tokenData = $tokenResponse->json();
        $accessToken = (string) ($tokenData['access_token'] ?? '');
        $refreshToken = isset($tokenData['refresh_token']) ? (string) $tokenData['refresh_token'] : null;
        $expiresIn = (int) ($tokenData['expires_in'] ?? 3600);

        if ($accessToken === '') {
            throw new DomainException('No se recibió un token de acceso válido desde Google.');
        }

        $googleEmail = null;
        $userInfo = Http::withToken($accessToken)->timeout(10)->get(self::USERINFO_URL);
        if ($userInfo->successful()) {
            $googleEmail = isset($userInfo['email']) ? (string) $userInfo['email'] : null;
        }

        return GoogleIntegration::updateOrCreate(
            ['user_id' => $user->id],
            [
                'google_email' => $googleEmail ?? $existing?->google_email,
                'access_token' => $accessToken,
                'refresh_token' => $refreshToken ?? $existing?->refresh_token,
                'token_expires_at' => now()->addSeconds(max(60, $expiresIn)),
                'is_connected' => true,
            ]
        );
    }

    public function getValidAccessToken(GoogleIntegration $integration): string
    {
        if (! $integration->is_connected || empty($integration->access_token)) {
            throw new DomainException('Tu cuenta de Google no está conectada.');
        }

        if (! $integration->isTokenExpired()) {
            return (string) $integration->access_token;
        }

        if (empty($integration->refresh_token)) {
            $integration->update(['is_connected' => false]);
            throw new DomainException('La sesión de Google expiró. Por favor vuelve a conectar tu cuenta.');
        }

        $creds = $this->resolveCredentials($integration);

        $response = Http::asForm()
            ->timeout(15)
            ->post(self::TOKEN_URL, [
                'client_id' => $creds['client_id'],
                'client_secret' => $creds['client_secret'],
                'refresh_token' => (string) $integration->refresh_token,
                'grant_type' => 'refresh_token',
            ]);

        if (! $response->successful()) {
            $integration->update(['is_connected' => false]);
            throw new DomainException('No se pudo renovar el acceso con Google. Reconecta tu cuenta.');
        }

        /** @var array<string, mixed> $data */
        $data = $response->json();
        $newAccessToken = (string) ($data['access_token'] ?? '');
        $expiresIn = (int) ($data['expires_in'] ?? 3600);

        $integration->update([
            'access_token' => $newAccessToken,
            'token_expires_at' => now()->addSeconds(max(60, $expiresIn)),
            'is_connected' => true,
        ]);

        return $newAccessToken;
    }

    public function disconnect(User $user): void
    {
        $integration = $user->googleIntegration;
        if ($integration === null) {
            return;
        }

        if (! empty($integration->access_token)) {
            try {
                Http::asForm()->timeout(8)->post(self::REVOKE_URL, [
                    'token' => (string) $integration->access_token,
                ]);
            } catch (\Throwable) {
                // Continuar con desconexión local
            }
        }

        $integration->update([
            'access_token' => null,
            'refresh_token' => null,
            'token_expires_at' => null,
            'is_connected' => false,
        ]);
    }

    /**
     * Prioriza las credenciales guardadas desde el panel web (cifradas en BD) y usa .env como respaldo.
     *
     * @return array{client_id: string, client_secret: string}
     */
    private function resolveCredentials(?GoogleIntegration $integration): array
    {
        if ($integration !== null && $integration->hasCustomCredentials()) {
            return [
                'client_id' => (string) $integration->custom_client_id,
                'client_secret' => (string) $integration->custom_client_secret,
            ];
        }

        return [
            'client_id' => (string) (config('services.google.client_id') ?? ''),
            'client_secret' => (string) (config('services.google.client_secret') ?? ''),
        ];
    }
}
