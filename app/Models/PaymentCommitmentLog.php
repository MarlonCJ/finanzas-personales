<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentCommitmentLog extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'payment_commitment_id',
        'user_id',
        'account_id',
        'transaction_id',
        'amount',
        'currency',
        'scheduled_for',
        'paid_at',
        'execution_mode',
        'status',
        'account_balance_before',
        'account_balance_after',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'scheduled_for' => 'date',
            'paid_at' => 'datetime',
            'account_balance_before' => 'decimal:2',
            'account_balance_after' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<PaymentCommitment, $this>
     */
    public function commitment(): BelongsTo
    {
        return $this->belongsTo(PaymentCommitment::class, 'payment_commitment_id');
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
     * @return BelongsTo<Transaction, $this>
     */
    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }
}
