<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PlannedEventType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlannedExpenseEvent extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'category_id',
        'account_id',
        'title',
        'event_type',
        'estimated_amount',
        'currency',
        'event_date',
        'reminder_days_before',
        'google_event_id',
        'google_event_link',
        'notes',
        'synced_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'event_type' => PlannedEventType::class,
            'estimated_amount' => 'decimal:2',
            'event_date' => 'date',
            'reminder_days_before' => 'integer',
            'synced_at' => 'datetime',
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
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return BelongsTo<Account, $this>
     */
    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }
}
