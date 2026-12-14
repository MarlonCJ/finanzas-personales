<?php

declare(strict_types=1);

namespace App\Http\Requests\Transactions;

use App\Enums\TransactionType;
use App\Models\Transaction;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Transaction|null $transaction */
        $transaction = $this->route('transaction');

        return $this->user() !== null
            && $transaction !== null
            && $this->user()->can('update', $transaction);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $userId = (int) $this->user()?->id;
        $typeValue = (string) $this->input('type');
        $type = TransactionType::tryFrom($typeValue);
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
            'transaction_date' => ['required', 'date'],
            'description' => ['required', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'reference' => ['nullable', 'string', 'max:100'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            'remove_attachment' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'type.required' => 'Selecciona el tipo de movimiento.',
            'account_id.required' => 'Selecciona una cuenta.',
            'account_id.exists' => 'La cuenta seleccionada no es válida.',
            'destination_account_id.required' => 'Selecciona la cuenta de destino para la transferencia.',
            'destination_account_id.different' => 'La cuenta de destino debe ser distinta a la cuenta origen.',
            'destination_account_id.exists' => 'La cuenta de destino seleccionada no es válida.',
            'category_id.required' => 'Selecciona una categoría.',
            'category_id.exists' => 'La categoría seleccionada no es válida o no coincide con el tipo de movimiento.',
            'amount.required' => 'Ingresa el monto del movimiento.',
            'amount.numeric' => 'El monto debe ser un valor numérico.',
            'amount.decimal' => 'El monto admite máximo 2 decimales.',
            'amount.gt' => 'El monto debe ser mayor a cero.',
            'transaction_date.required' => 'Ingresa la fecha del movimiento.',
            'transaction_date.date' => 'Ingresa una fecha válida.',
            'description.required' => 'Ingresa una descripción breve del movimiento.',
            'attachment.mimes' => 'El comprobante debe ser una imagen (JPG, PNG, WEBP) o un archivo PDF.',
            'attachment.max' => 'El comprobante no puede superar los 5 MB.',
        ];
    }
}
