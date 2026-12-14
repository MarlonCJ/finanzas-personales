<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\SavingsGoalStatus;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Database\Factories\SavingsGoalFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SavingsGoal extends Model
{
    /** @use HasFactory<SavingsGoalFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'account_id',
        'name',
        'target_amount',
        'current_amount',
        'currency',
        'target_date',
        'status',
        'color',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'target_amount' => 'decimal:2',
            'current_amount' => 'decimal:2',
            'target_date' => 'date',
            'status' => SavingsGoalStatus::class,
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Account, $this>
     */
    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function progressPercentage(): float
    {
        $targetCents = Money::toCents((string) $this->target_amount);
        if ($targetCents <= 0) {
            return 0.0;
        }

        $currentCents = Money::toCents((string) $this->current_amount);

        return round(($currentCents / $targetCents) * 100, 1);
    }

    public function remainingAmount(): string
    {
        $diff = Money::toCents((string) $this->target_amount) - Money::toCents((string) $this->current_amount);

        return Money::fromCents(max(0, $diff));
    }

    public function suggestedMonthlyContribution(): ?string
    {
        if ($this->target_date === null || $this->status !== SavingsGoalStatus::Active) {
            return null;
        }

        $remainingCents = Money::toCents($this->remainingAmount());
        if ($remainingCents <= 0) {
            return '0.00';
        }

        $today = CarbonImmutable::today();
        $target = CarbonImmutable::parse($this->target_date->toDateString());
        if ($target->lte($today)) {
            return Money::fromCents($remainingCents);
        }

        $monthsRemaining = max(1, (int) ceil($today->diffInDays($target) / 30));

        return Money::fromCents((int) ceil($remainingCents / $monthsRemaining));
    }
}
