<?php

declare(strict_types=1);

namespace App\Enums;

enum CommitmentStatus: string
{
    case Active = 'active';
    case Paused = 'paused';
    case Completed = 'completed';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Activo',
            self::Paused => 'Pausado',
            self::Completed => 'Completado',
        };
    }
}
