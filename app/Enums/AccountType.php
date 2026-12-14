<?php

declare(strict_types=1);

namespace App\Enums;

enum AccountType: string
{
    case Cash = 'cash';
    case Bank = 'bank';
    case DigitalWallet = 'digital_wallet';
    case CreditCard = 'credit_card';

    public function label(): string
    {
        return match ($this) {
            self::Cash => 'Efectivo',
            self::Bank => 'Cuenta bancaria',
            self::DigitalWallet => 'Billetera digital',
            self::CreditCard => 'Tarjeta de crédito',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Cash => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
            self::Bank => 'bg-sky-50 text-sky-700 ring-sky-600/20',
            self::DigitalWallet => 'bg-violet-50 text-violet-700 ring-violet-600/20',
            self::CreditCard => 'bg-amber-50 text-amber-700 ring-amber-600/20',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }
}
