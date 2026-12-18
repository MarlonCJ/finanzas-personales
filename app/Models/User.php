<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'default_currency',
        'avatar_path',
        'password',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * @return HasMany<Account, $this>
     */
    public function accounts(): HasMany
    {
        return $this->hasMany(Account::class);
    }

    /**
     * @return HasMany<Category, $this>
     */
    public function categories(): HasMany
    {
        return $this->hasMany(Category::class);
    }

    /**
     * @return HasMany<Transaction, $this>
     */
    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    /**
     * @return HasMany<Budget, $this>
     */
    public function budgets(): HasMany
    {
        return $this->hasMany(Budget::class);
    }

    /**
     * @return HasMany<RecurringTransaction, $this>
     */
    public function recurringTransactions(): HasMany
    {
        return $this->hasMany(RecurringTransaction::class);
    }

    /**
     * @return HasMany<SavingsGoal, $this>
     */
    public function savingsGoals(): HasMany
    {
        return $this->hasMany(SavingsGoal::class);
    }

    /**
     * @return HasMany<PaymentCommitment, $this>
     */
    public function paymentCommitments(): HasMany
    {
        return $this->hasMany(PaymentCommitment::class);
    }

    /**
     * @return HasMany<PaymentCommitmentLog, $this>
     */
    public function paymentCommitmentLogs(): HasMany
    {
        return $this->hasMany(PaymentCommitmentLog::class);
    }

    /**
     * @return HasOne<UserSetting, $this>
     */
    public function setting(): HasOne
    {
        return $this->hasOne(UserSetting::class);
    }

    /**
     * @return HasOne<GoogleIntegration, $this>
     */
    public function googleIntegration(): HasOne
    {
        return $this->hasOne(GoogleIntegration::class);
    }

    /**
     * @return HasMany<PlannedExpenseEvent, $this>
     */
    public function plannedExpenseEvents(): HasMany
    {
        return $this->hasMany(PlannedExpenseEvent::class);
    }

    /**
     * @return HasMany<DriveBackup, $this>
     */
    public function driveBackups(): HasMany
    {
        return $this->hasMany(DriveBackup::class);
    }

    public function effectiveSetting(): UserSetting
    {
        return $this->setting ?? new UserSetting(UserSetting::defaults());
    }
}
