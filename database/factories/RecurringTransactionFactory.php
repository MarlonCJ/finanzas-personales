<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\RecurrenceFrequency;
use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\Category;
use App\Models\RecurringTransaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RecurringTransaction>
 */
class RecurringTransactionFactory extends Factory
{
    protected $model = RecurringTransaction::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $today = now()->toDateString();

        return [
            'user_id' => User::factory(),
            'type' => TransactionType::Expense,
            'account_id' => Account::factory(),
            'destination_account_id' => null,
            'category_id' => Category::factory()->expense(),
            'amount' => '100000.00',
            'currency' => 'COP',
            'description' => 'Suscripción mensual',
            'notes' => null,
            'frequency' => RecurrenceFrequency::Monthly,
            'start_date' => $today,
            'next_run_date' => $today,
            'end_date' => null,
            'last_run_at' => null,
            'auto_create' => true,
            'is_active' => true,
        ];
    }
}
