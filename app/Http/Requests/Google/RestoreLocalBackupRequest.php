<?php

declare(strict_types=1);

namespace App\Http\Requests\Google;

use Illuminate\Foundation\Http\FormRequest;

class RestoreLocalBackupRequest extends FormRequest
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
        return [
            'backup_file' => ['required', 'file', 'mimes:json,txt', 'max:10240'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'backup_file.required' => 'Selecciona un archivo de copia de seguridad (.json).',
            'backup_file.mimes' => 'El archivo de copia de seguridad debe tener extensión .json.',
            'backup_file.max' => 'El archivo no puede superar los 10 MB.',
        ];
    }
}
