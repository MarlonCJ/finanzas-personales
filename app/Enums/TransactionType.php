<?php

declare(strict_types=1);

namespace App\Enums;

enum TransactionType: string
{
    case Income = 'income';
    case Expense = 'expense';
    case Transfer = 'transfer';

    public function label(): string
    {
        return match ($this) {
            self::Income => 'Ingreso',
            self::Expense => 'Gasto',
            self::Transfer => 'Transferencia',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Income => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
            self::Expense => 'bg-rose-50 text-rose-700 ring-rose-600/20',
            self::Transfer => 'bg-indigo-50 text-indigo-700 ring-indigo-600/20',
        };
    }

    public function categoryType(): ?CategoryType
    {
        return match ($this) {
            self::Income => CategoryType::Income,
            self::Expense => CategoryType::Expense,
            self::Transfer => null,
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
