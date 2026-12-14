<?php

declare(strict_types=1);

namespace App\Enums;

enum UiTheme: string
{
    case Light = 'light';
    case Dark = 'dark';
    case System = 'system';

    public function label(): string
    {
        return match ($this) {
            self::Light => 'Claro',
            self::Dark => 'Oscuro',
            self::System => 'Automático (sistema)',
        };
    }
}
