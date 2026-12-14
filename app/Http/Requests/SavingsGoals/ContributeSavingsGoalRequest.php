<?php

declare(strict_types=1);

namespace App\Http\Requests\SavingsGoals;

use App\Models\SavingsGoal;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ContributeSavingsGoalRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var SavingsGoal|null $goal */
        $goal = $this->route('savingsGoal');

        return $this->user() !== null
            && $goal !== null
            && $this->user()->can('update', $goal);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $userId = (int) $this->user()?->id;

        return [
            'amount' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:999999999999.99'],
            'from_account_id' => ['nullable', 'integer', Rule::exists('accounts', 'id')->where('user_id', $userId)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'amount.required' => 'Ingresa el monto a aportar.',
            'amount.gt' => 'El aporte debe ser mayor a cero.',
            'from_account_id.exists' => 'La cuenta de origen seleccionada no es válida.',
        ];
    }
}
