<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\SavingsGoalStatus;
use App\Models\SavingsGoal;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SavingsGoal>
 */
class SavingsGoalFactory extends Factory
{
    protected $model = SavingsGoal::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'account_id' => null,
            'name' => 'Fondo de emergencia',
            'target_amount' => '3000000.00',
            'current_amount' => '0.00',
            'currency' => 'COP',
            'target_date' => now()->addMonths(6)->toDateString(),
            'status' => SavingsGoalStatus::Active,
            'color' => '#0d9488',
            'notes' => null,
        ];
    }
}
