<?php

declare(strict_types=1);

namespace App\Http\Requests\Google;

use App\Enums\CategoryType;
use App\Enums\PlannedEventType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePlannedExpenseEventRequest extends FormRequest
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
        $userId = (int) $this->user()?->id;

        return [
            'title' => ['required', 'string', 'max:160'],
            'event_type' => ['required', Rule::enum(PlannedEventType::class)],
            'estimated_amount' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:999999999999.99'],
            'event_date' => ['required', 'date'],
            'reminder_days_before' => ['required', 'integer', 'between:0,30'],
            'category_id' => [
                'nullable',
                'integer',
                Rule::exists('categories', 'id')
                    ->where('user_id', $userId)
                    ->where('type', CategoryType::Expense->value),
            ],
            'account_id' => [
                'nullable',
                'integer',
                Rule::exists('accounts', 'id')->where('user_id', $userId),
            ],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Ingresa un título para el evento o festividad.',
            'event_type.required' => 'Selecciona el tipo de evento.',
            'estimated_amount.required' => 'Ingresa el monto estimado.',
            'estimated_amount.gt' => 'El monto estimado debe ser mayor a cero.',
            'event_date.required' => 'Selecciona la fecha del evento.',
            'reminder_days_before.between' => 'El recordatorio debe estar entre 0 y 30 días antes.',
            'category_id.exists' => 'La categoría seleccionada no es válida.',
            'account_id.exists' => 'La cuenta seleccionada no es válida.',
        ];
    }
}
