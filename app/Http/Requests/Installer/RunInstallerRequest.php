<?php

declare(strict_types=1);

namespace App\Http\Requests\Installer;

use App\Enums\AccentColor;
use App\Enums\UiTheme;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RunInstallerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'app_name' => ['required', 'string', 'max:80'],
            'db_connection' => ['required', Rule::in(['sqlite', 'mysql'])],
            'data_directory' => ['nullable', 'string', 'max:255'],
            'db_host' => ['required_if:db_connection,mysql', 'nullable', 'string', 'max:120'],
            'db_port' => ['required_if:db_connection,mysql', 'nullable', 'integer', 'between:1,65535'],
            'db_database' => ['required_if:db_connection,mysql', 'nullable', 'string', 'max:100'],
            'db_username' => ['required_if:db_connection,mysql', 'nullable', 'string', 'max:100'],
            'db_password' => ['nullable', 'string', 'max:150'],
            'admin_name' => ['required', 'string', 'max:120'],
            'admin_email' => ['required', 'string', 'lowercase', 'email', 'max:255'],
            'default_currency' => ['required', Rule::in(['COP', 'USD', 'EUR'])],
            'admin_password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
            'theme' => ['required', Rule::enum(UiTheme::class)],
            'accent_color' => ['required', Rule::enum(AccentColor::class)],
            'create_desktop_shortcut' => ['sometimes', 'boolean'],
            'backup_file' => ['nullable', 'file', 'mimes:json,txt', 'max:10240'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'app_name.required' => 'Ingresa un nombre para tu aplicación.',
            'admin_name.required' => 'Ingresa tu nombre completo.',
            'admin_email.required' => 'Ingresa tu correo electrónico.',
            'admin_email.email' => 'Ingresa un correo electrónico válido.',
            'admin_password.required' => 'Crea una contraseña de acceso.',
            'admin_password.min' => 'La contraseña debe tener al menos 8 caracteres.',
            'admin_password.confirmed' => 'Las dos contraseñas no coinciden.',
            'backup_file.mimes' => 'Selecciona un archivo de copia de seguridad válido.',
        ];
    }
}
