<?php

declare(strict_types=1);

namespace App\Http\Requests\Settings;

use App\Enums\AccentColor;
use App\Enums\UiDensity;
use App\Enums\UiTheme;
use App\Models\UserSetting;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'theme' => ['required', Rule::enum(UiTheme::class)],
            'accent_color' => ['required', Rule::enum(AccentColor::class)],
            'density' => ['required', Rule::enum(UiDensity::class)],
            'sidebar_collapsed' => ['sometimes', 'boolean'],
            'hide_balances' => ['sometimes', 'boolean'],
            'show_decimals' => ['sometimes', 'boolean'],
            'sound_effects_enabled' => ['sometimes', 'boolean'],
            'default_landing_route' => [
                'required',
                'string',
                Rule::in(array_keys(UserSetting::landingRouteOptions())),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'theme.required' => 'Selecciona un tema visual.',
            'accent_color.required' => 'Selecciona un color de acento.',
            'density.required' => 'Selecciona la densidad de interfaz.',
            'default_landing_route.in' => 'Selecciona una pantalla inicial válida.',
        ];
    }
}
