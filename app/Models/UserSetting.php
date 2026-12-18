<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AccentColor;
use App\Enums\UiDensity;
use App\Enums\UiTheme;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserSetting extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'theme',
        'accent_color',
        'density',
        'sidebar_collapsed',
        'hide_balances',
        'show_decimals',
        'sound_effects_enabled',
        'default_landing_route',
        'onboarding_completed_at',
        'auto_backup_enabled',
        'auto_backup_frequency',
        'auto_backup_retention',
        'local_backup_directory',
        'last_local_backup_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'theme' => UiTheme::class,
            'accent_color' => AccentColor::class,
            'density' => UiDensity::class,
            'sidebar_collapsed' => 'boolean',
            'hide_balances' => 'boolean',
            'show_decimals' => 'boolean',
            'sound_effects_enabled' => 'boolean',
            'onboarding_completed_at' => 'datetime',
            'auto_backup_enabled' => 'boolean',
            'auto_backup_retention' => 'integer',
            'last_local_backup_at' => 'datetime',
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
     * @return array<string, mixed>
     */
    public static function defaults(): array
    {
        return [
            'theme' => UiTheme::Light,
            'accent_color' => AccentColor::Teal,
            'density' => UiDensity::Comfortable,
            'sidebar_collapsed' => false,
            'hide_balances' => false,
            'show_decimals' => false,
            'sound_effects_enabled' => true,
            'default_landing_route' => 'dashboard',
            'onboarding_completed_at' => null,
            'auto_backup_enabled' => true,
            'auto_backup_frequency' => 'daily',
            'auto_backup_retention' => 10,
            'local_backup_directory' => null,
            'last_local_backup_at' => null,
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function backupFrequencyOptions(): array
    {
        return [
            'daily' => 'Cada día (recomendado)',
            'every_3_days' => 'Cada 3 días',
            'weekly' => 'Cada semana (7 días)',
            'biweekly' => 'Cada 15 días',
            'monthly' => 'Cada mes (30 días)',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function landingRouteOptions(): array
    {
        return [
            'dashboard' => 'Dashboard principal',
            'transactions.index' => 'Movimientos',
            'budgets.index' => 'Presupuestos',
            'accounts.index' => 'Cuentas',
        ];
    }
}
