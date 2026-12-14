<?php

declare(strict_types=1);

namespace App\Http\Requests\SavingsGoals;

use App\Models\SavingsGoal;
use Illuminate\Foundation\Http\FormRequest;

class WithdrawSavingsGoalRequest extends FormRequest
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
        return [
            'amount' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:999999999999.99'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'amount.required' => 'Ingresa el monto a retirar.',
            'amount.gt' => 'El retiro debe ser mayor a cero.',
        ];
    }
}
