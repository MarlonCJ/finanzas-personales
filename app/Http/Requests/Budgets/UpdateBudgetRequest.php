<?php

declare(strict_types=1);

namespace App\Http\Requests\Budgets;

use App\Enums\CategoryType;
use App\Models\Budget;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBudgetRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Budget|null $budget */
        $budget = $this->route('budget');

        return $this->user() !== null
            && $budget !== null
            && $this->user()->can('update', $budget);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $userId = (int) $this->user()?->id;
        /** @var Budget $budget */
        $budget = $this->route('budget');
        $year = (int) $this->input('year', $budget->year);
        $month = (int) $this->input('month', $budget->month);

        return [
            'category_id' => [
                'required',
                'integer',
                Rule::exists('categories', 'id')
                    ->where('user_id', $userId)
                    ->where('type', CategoryType::Expense->value),
                Rule::unique('budgets', 'category_id')
                    ->where('user_id', $userId)
                    ->where('year', $year)
                    ->where('month', $month)
                    ->ignore($budget->id),
            ],
            'year' => ['required', 'integer', 'between:2020,2100'],
            'month' => ['required', 'integer', 'between:1,12'],
            'amount' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:999999999999.99'],
            'alert_threshold' => ['required', 'integer', 'between:1,100'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'category_id.required' => 'Selecciona una categoría de gasto.',
            'category_id.exists' => 'La categoría seleccionada no es válida o no es de tipo gasto.',
            'category_id.unique' => 'Ya existe otro presupuesto para esta categoría en ese mes.',
            'amount.required' => 'Ingresa el límite presupuestado.',
            'amount.gt' => 'El presupuesto debe ser mayor a cero.',
            'amount.decimal' => 'El monto admite máximo 2 decimales.',
            'alert_threshold.between' => 'El umbral de alerta debe estar entre 1% y 100%.',
        ];
    }
}
