<?php

declare(strict_types=1);

namespace App\Http\Requests\RecurringTransactions;

use App\Enums\RecurrenceFrequency;
use App\Enums\TransactionType;
use App\Models\RecurringTransaction;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRecurringTransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var RecurringTransaction|null $recurring */
        $recurring = $this->route('recurringTransaction');

        return $this->user() !== null
            && $recurring !== null
            && $this->user()->can('update', $recurring);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $userId = (int) $this->user()?->id;
        $type = TransactionType::tryFrom((string) $this->input('type'));
        $expectedCategoryType = $type?->categoryType()?->value;

        return [
            'type' => ['required', Rule::enum(TransactionType::class)],
            'account_id' => [
                'required',
                'integer',
                Rule::exists('accounts', 'id')->where('user_id', $userId),
            ],
            'destination_account_id' => [
                'exclude_unless:type,'.TransactionType::Transfer->value,
                'required',
                'integer',
                'different:account_id',
                Rule::exists('accounts', 'id')->where('user_id', $userId),
            ],
            'category_id' => [
                'exclude_if:type,'.TransactionType::Transfer->value,
                'required',
                'integer',
                Rule::exists('categories', 'id')
                    ->where('user_id', $userId)
                    ->where('type', $expectedCategoryType ?? ''),
            ],
            'amount' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:999999999999.99'],
            'description' => ['required', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'frequency' => ['required', Rule::enum(RecurrenceFrequency::class)],
            'start_date' => ['required', 'date'],
            'next_run_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'auto_create' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'type.required' => 'Selecciona el tipo de movimiento.',
            'account_id.exists' => 'La cuenta seleccionada no es válida.',
            'destination_account_id.different' => 'La cuenta de destino debe ser distinta a la origen.',
            'destination_account_id.exists' => 'La cuenta de destino seleccionada no es válida.',
            'category_id.exists' => 'La categoría seleccionada no es válida o no coincide con el tipo.',
            'amount.gt' => 'El monto debe ser mayor a cero.',
            'description.required' => 'Ingresa una descripción.',
            'frequency.required' => 'Selecciona la frecuencia.',
            'next_run_date.required' => 'Ingresa la próxima fecha programada.',
            'end_date.after_or_equal' => 'La fecha de fin debe ser igual o posterior a la fecha de inicio.',
        ];
    }
}
