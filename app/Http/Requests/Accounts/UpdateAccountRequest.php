<?php

declare(strict_types=1);

namespace App\Http\Requests\Accounts;

use App\Enums\AccountType;
use App\Models\Account;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Account|null $account */
        $account = $this->route('account');

        return $this->user() !== null
            && $account !== null
            && $this->user()->can('update', $account);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'type' => ['required', Rule::enum(AccountType::class)],
            'currency' => ['required', 'string', 'size:3', Rule::in(['COP', 'USD', 'EUR'])],
            'initial_balance' => ['required', 'numeric', 'decimal:0,2', 'min:-999999999999.99', 'max:999999999999.99'],
            'credit_limit' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:999999999999.99'],
            'billing_day' => ['nullable', 'integer', 'between:1,31'],
            'payment_due_day' => ['nullable', 'integer', 'between:1,31'],
            'color' => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'icon' => ['nullable', 'string', 'max:50'],
            'is_active' => ['sometimes', 'boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Ingresa un nombre para la cuenta.',
            'type.required' => 'Selecciona el tipo de cuenta.',
            'currency.in' => 'Selecciona una moneda válida.',
            'initial_balance.required' => 'Ingresa el saldo inicial.',
            'initial_balance.numeric' => 'El saldo inicial debe ser un valor numérico.',
            'initial_balance.decimal' => 'El saldo inicial admite máximo 2 decimales.',
            'credit_limit.decimal' => 'El cupo de crédito admite máximo 2 decimales.',
            'billing_day.between' => 'El día de corte debe estar entre 1 y 31.',
            'payment_due_day.between' => 'El día límite de pago debe estar entre 1 y 31.',
            'color.regex' => 'Selecciona un color hexadecimal válido.',
        ];
    }
}
