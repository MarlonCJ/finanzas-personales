<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\AccountType;
use App\Models\Account;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Account>
 */
class AccountFactory extends Factory
{
    protected $model = Account::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $balance = number_format($this->faker->numberBetween(0, 5_000_000), 2, '.', '');

        return [
            'user_id' => User::factory(),
            'name' => $this->faker->randomElement(['Efectivo', 'Bancolombia Ahorros', 'Nequi', 'Daviplata', 'Visa Clásica']).' '.$this->faker->numberBetween(1, 99),
            'type' => $this->faker->randomElement(AccountType::cases()),
            'currency' => 'COP',
            'initial_balance' => $balance,
            'current_balance' => $balance,
            'credit_limit' => null,
            'billing_day' => null,
            'payment_due_day' => null,
            'color' => '#0f766e',
            'icon' => 'wallet',
            'is_active' => true,
            'notes' => null,
        ];
    }

    public function withBalance(string $balance): static
    {
        return $this->state(fn (): array => [
            'initial_balance' => $balance,
            'current_balance' => $balance,
        ]);
    }
}
