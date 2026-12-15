<?php

declare(strict_types=1);

namespace App\Support;

use InvalidArgumentException;

final class Money
{
    private static bool $defaultShowDecimals = false;

    public static function setDefaultShowDecimals(bool $show): void
    {
        self::$defaultShowDecimals = $show;
    }

    /**
     * Convierte un monto decimal (string o int) a centavos enteros sin usar flotantes.
     */
    public static function toCents(string|int $amount): int
    {
        if (is_int($amount)) {
            return $amount * 100;
        }

        $normalized = trim($amount);
        if (! preg_match('/^(-)?(\d+)(?:\.(\d{1,2}))?$/', $normalized, $matches)) {
            throw new InvalidArgumentException("Monto decimal inválido: {$amount}");
        }

        $isNegative = ($matches[1] ?? '') === '-';
        $whole = (int) $matches[2];
        $fraction = str_pad($matches[3] ?? '0', 2, '0', STR_PAD_RIGHT);
        $cents = ($whole * 100) + (int) $fraction;

        return $isNegative ? -$cents : $cents;
    }

    /**
     * Convierte centavos enteros a cadena DECIMAL(15,2).
     */
    public static function fromCents(int $cents): string
    {
        $isNegative = $cents < 0;
        $abs = abs($cents);
        $whole = intdiv($abs, 100);
        $fraction = str_pad((string) ($abs % 100), 2, '0', STR_PAD_LEFT);

        return ($isNegative ? '-' : '').$whole.'.'.$fraction;
    }

    public static function add(string|int $a, string|int $b): string
    {
        return self::fromCents(self::toCents($a) + self::toCents($b));
    }

    public static function subtract(string|int $a, string|int $b): string
    {
        return self::fromCents(self::toCents($a) - self::toCents($b));
    }

    public static function compare(string|int $a, string|int $b): int
    {
        return self::toCents($a) <=> self::toCents($b);
    }

    public static function format(string|int $amount, string $currency = 'COP', ?bool $alwaysShowDecimals = null): string
    {
        $showDecimals = $alwaysShowDecimals ?? self::$defaultShowDecimals;
        $cents = self::toCents($amount);
        $isNegative = $cents < 0;
        $abs = abs($cents);
        $whole = (string) intdiv($abs, 100);
        $fraction = $abs % 100;

        $formattedWhole = preg_replace('/\B(?=(\d{3})+(?!\d))/', '.', $whole) ?? $whole;
        $formatted = $formattedWhole;

        if ($showDecimals || $fraction > 0) {
            $formatted .= ','.str_pad((string) $fraction, 2, '0', STR_PAD_LEFT);
        }

        $prefix = match (strtoupper($currency)) {
            'COP' => '$',
            'USD' => 'US$',
            'EUR' => '€',
            default => strtoupper($currency).' ',
        };

        return ($isNegative ? '-' : '').$prefix.' '.$formatted;
    }
}
