<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\CommitmentScheduleType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PaymentCommitmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:160'],
            'creditor' => ['nullable', 'string', 'max:120'],
            'account_id' => ['required', 'integer', 'exists:accounts,id'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:999999999999.99'],
            'schedule_type' => ['required', Rule::enum(CommitmentScheduleType::class)],
            'custom_interval_days' => ['nullable', 'required_if:schedule_type,custom_days', 'integer', 'min:1', 'max:365'],
            'next_due_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:next_due_date'],
            'remind_days_before' => ['nullable', 'integer', 'min:0', 'max:60'],
            'auto_pay' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Indica el nombre del compromiso o pago.',
            'account_id.required' => 'Selecciona la cuenta desde donde se descontará el pago.',
            'amount.required' => 'Ingresa el monto del compromiso.',
            'amount.min' => 'El monto debe ser mayor a 0.',
            'next_due_date.required' => 'Selecciona la fecha programada del pago.',
            'custom_interval_days.required_if' => 'Indica cada cuántos días se repite el compromiso.',
        ];
    }
}
