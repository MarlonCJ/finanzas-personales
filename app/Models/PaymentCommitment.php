<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\CommitmentScheduleType;
use App\Enums\CommitmentStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PaymentCommitment extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'account_id',
        'category_id',
        'title',
        'creditor',
        'amount',
        'currency',
        'schedule_type',
        'custom_interval_days',
        'next_due_date',
        'end_date',
        'remind_days_before',
        'auto_pay',
        'status',
        'last_paid_at',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'schedule_type' => CommitmentScheduleType::class,
            'custom_interval_days' => 'integer',
            'next_due_date' => 'date',
            'end_date' => 'date',
            'remind_days_before' => 'integer',
            'auto_pay' => 'boolean',
            'status' => CommitmentStatus::class,
            'last_paid_at' => 'datetime',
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

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return HasMany<PaymentCommitmentLog, $this>
     */
    public function logs(): HasMany
    {
        return $this->hasMany(PaymentCommitmentLog::class, 'payment_commitment_id');
    }

    /**
     * @param  Builder<PaymentCommitment>  $query
     * @return Builder<PaymentCommitment>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', CommitmentStatus::Active->value);
    }

    public function daysUntilDue(): int
    {
        return (int) now()->startOfDay()->diffInDays($this->next_due_date->copy()->startOfDay(), false);
    }

    public function isOverdue(): bool
    {
        return $this->status === CommitmentStatus::Active && $this->daysUntilDue() < 0;
    }

    public function isDueSoon(): bool
    {
        if ($this->status !== CommitmentStatus::Active) {
            return false;
        }
        $days = $this->daysUntilDue();

        return $days >= 0 && $days <= max(0, (int) $this->remind_days_before);
    }
}
