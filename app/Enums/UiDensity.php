<?php

declare(strict_types=1);

namespace App\Enums;

enum UiDensity: string
{
    case Comfortable = 'comfortable';
    case Compact = 'compact';

    public function label(): string
    {
        return match ($this) {
            self::Comfortable => 'Cómoda (espaciado estándar)',
            self::Compact => 'Compacta (más información en pantalla)',
        };
    }
}
