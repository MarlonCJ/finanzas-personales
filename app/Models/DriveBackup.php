<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DriveBackup extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'file_name',
        'backup_type',
        'period_from',
        'period_to',
        'transactions_count',
        'file_size_bytes',
        'google_file_id',
        'google_web_view_link',
        'status',
        'error_message',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'period_from' => 'date',
            'period_to' => 'date',
            'transactions_count' => 'integer',
            'file_size_bytes' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
