<?php

declare(strict_types=1);

namespace App\Enums;

enum AccentColor: string
{
    case Teal = 'teal';
    case Indigo = 'indigo';
    case Sky = 'sky';
    case Violet = 'violet';
    case Emerald = 'emerald';
    case Rose = 'rose';
    case Amber = 'amber';

    public function label(): string
    {
        return match ($this) {
            self::Teal => 'Verde petróleo',
            self::Indigo => 'Índigo',
            self::Sky => 'Azul cielo',
            self::Violet => 'Violeta',
            self::Emerald => 'Esmeralda',
            self::Rose => 'Rosa coral',
            self::Amber => 'Ámbar dorado',
        };
    }

    /**
     * Paleta hexadecimal segura para variables CSS del tema.
     *
     * @return array{50: string, 100: string, 600: string, 700: string, 800: string}
     */
    public function palette(): array
    {
        return match ($this) {
            self::Teal => [
                '50' => '#f0fdfa',
                '100' => '#ccfbf1',
                '600' => '#0d9488',
                '700' => '#0f766e',
                '800' => '#115e59',
            ],
            self::Indigo => [
                '50' => '#eef2ff',
                '100' => '#e0e7ff',
                '600' => '#4f46e5',
                '700' => '#4338ca',
                '800' => '#3730a3',
            ],
            self::Sky => [
                '50' => '#f0f9ff',
                '100' => '#e0f2fe',
                '600' => '#0284c7',
                '700' => '#0369a1',
                '800' => '#075985',
            ],
            self::Violet => [
                '50' => '#f5f3ff',
                '100' => '#ede9fe',
                '600' => '#7c3aed',
                '700' => '#6d28d9',
                '800' => '#5b21b6',
            ],
            self::Emerald => [
                '50' => '#ecfdf5',
                '100' => '#d1fae5',
                '600' => '#059669',
                '700' => '#047857',
                '800' => '#065f46',
            ],
            self::Rose => [
                '50' => '#fff1f2',
                '100' => '#ffe4e6',
                '600' => '#e11d48',
                '700' => '#be123c',
                '800' => '#9f1239',
            ],
            self::Amber => [
                '50' => '#fffbeb',
                '100' => '#fef3c7',
                '600' => '#d97706',
                '700' => '#b45309',
                '800' => '#92400e',
            ],
        };
    }

    public function swatchHex(): string
    {
        return $this->palette()['600'];
    }
}
