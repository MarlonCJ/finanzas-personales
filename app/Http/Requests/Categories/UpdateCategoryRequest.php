<?php

declare(strict_types=1);

namespace App\Http\Requests\Categories;

use App\Enums\CategoryType;
use App\Models\Category;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Category|null $category */
        $category = $this->route('category');

        return $this->user() !== null
            && $category !== null
            && $this->user()->can('update', $category);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $userId = (int) $this->user()?->id;
        /** @var Category $category */
        $category = $this->route('category');
        $type = (string) $this->input('type', $category->type->value);

        return [
            'name' => ['required', 'string', 'max:100'],
            'type' => ['required', Rule::enum(CategoryType::class)],
            'parent_id' => [
                'nullable',
                'integer',
                Rule::notIn([$category->id]),
                Rule::exists('categories', 'id')
                    ->where('user_id', $userId)
                    ->where('type', $type)
                    ->whereNull('parent_id'),
            ],
            'color' => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'icon' => ['nullable', 'string', 'max:50'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Ingresa un nombre para la categoría.',
            'type.required' => 'Selecciona el tipo de categoría.',
            'parent_id.not_in' => 'Una categoría no puede ser su propia categoría padre.',
            'parent_id.exists' => 'La categoría padre seleccionada no es válida o no coincide con el tipo.',
            'color.regex' => 'Selecciona un color hexadecimal válido.',
        ];
    }
}
