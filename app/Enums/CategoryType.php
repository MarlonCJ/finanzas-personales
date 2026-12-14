<?php

declare(strict_types=1);

namespace App\Enums;

enum CategoryType: string
{
    case Income = 'income';
    case Expense = 'expense';

    public function label(): string
    {
        return match ($this) {
            self::Income => 'Ingreso',
            self::Expense => 'Gasto',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Income => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
            self::Expense => 'bg-rose-50 text-rose-700 ring-rose-600/20',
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
