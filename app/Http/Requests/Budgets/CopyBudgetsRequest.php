<?php

declare(strict_types=1);

namespace App\Http\Requests\Budgets;

use Illuminate\Foundation\Http\FormRequest;

class CopyBudgetsRequest extends FormRequest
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
        return [
            'year' => ['required', 'integer', 'between:2020,2100'],
            'month' => ['required', 'integer', 'between:1,12'],
        ];
    }
}
