<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Transaction>
 */
class TransactionFactory extends Factory
{
    protected $model = Transaction::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'type' => TransactionType::Expense,
            'account_id' => Account::factory(),
            'destination_account_id' => null,
            'category_id' => Category::factory()->expense(),
            'amount' => number_format($this->faker->numberBetween(5_000, 500_000), 2, '.', ''),
            'currency' => 'COP',
            'exchange_rate' => '1.000000',
            'transaction_date' => now()->toDateString(),
            'description' => $this->faker->sentence(3),
            'notes' => null,
            'reference' => null,
            'attachment_path' => null,
        ];
    }
}
