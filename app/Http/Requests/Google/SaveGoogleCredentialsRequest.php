<?php

declare(strict_types=1);

namespace App\Http\Requests\Google;

use Illuminate\Foundation\Http\FormRequest;

class SaveGoogleCredentialsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        $hasSecret = filled($this->user()?->googleIntegration?->custom_client_secret);

        return [
            'client_id' => ['required', 'string', 'max:255'],
            'client_secret' => [$hasSecret ? 'nullable' : 'required', 'string', 'max:255'],
            'drive_folder_name' => ['required', 'string', 'max:120'],
            'calendar_id' => ['required', 'string', 'max:150'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'client_id.required' => 'Ingresa tu Google Client ID.',
            'client_secret.required' => 'Ingresa tu Google Client Secret.',
            'drive_folder_name.required' => 'Ingresa el nombre de la carpeta para los backups en Google Drive.',
            'calendar_id.required' => 'Ingresa el ID de calendario (usa "primary" para tu calendario principal).',
        ];
    }
}
