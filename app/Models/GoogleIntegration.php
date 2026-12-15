<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GoogleIntegration extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'google_email',
        'custom_client_id',
        'custom_client_secret',
        'access_token',
        'refresh_token',
        'token_expires_at',
        'calendar_id',
        'drive_folder_id',
        'drive_folder_name',
        'is_connected',
        'remote_sync_enabled',
        'last_drive_sync_at',
        'last_drive_file_id',
        'last_drive_modified_time',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'custom_client_secret',
        'access_token',
        'refresh_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'custom_client_id' => 'encrypted',
            'custom_client_secret' => 'encrypted',
            'access_token' => 'encrypted',
            'refresh_token' => 'encrypted',
            'token_expires_at' => 'datetime',
            'is_connected' => 'boolean',
            'remote_sync_enabled' => 'boolean',
            'last_drive_sync_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function hasCustomCredentials(): bool
    {
        return filled($this->custom_client_id) && filled($this->custom_client_secret);
    }

    public function isTokenExpired(): bool
    {
        if ($this->token_expires_at === null) {
            return true;
        }

        return $this->token_expires_at->subMinute()->isPast();
    }
}
