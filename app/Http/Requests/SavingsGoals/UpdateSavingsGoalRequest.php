<?php

declare(strict_types=1);

namespace App\Http\Requests\SavingsGoals;

use App\Enums\SavingsGoalStatus;
use App\Models\SavingsGoal;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSavingsGoalRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:120'],
            'account_id' => ['nullable', 'integer', Rule::exists('accounts', 'id')->where('user_id', $userId)],
            'target_amount' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:999999999999.99'],
            'target_date' => ['nullable', 'date'],
            'status' => ['sometimes', Rule::enum(SavingsGoalStatus::class)],
            'color' => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Ingresa un nombre para la meta.',
            'account_id.exists' => 'La cuenta seleccionada no es válida.',
            'target_amount.required' => 'Ingresa el monto objetivo.',
            'target_amount.gt' => 'El monto objetivo debe ser mayor a cero.',
        ];
    }
}
