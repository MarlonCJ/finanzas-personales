<?php

declare(strict_types=1);

namespace App\Enums;

enum BudgetStatus: string
{
    case OnTrack = 'on_track';
    case Warning = 'warning';
    case Exceeded = 'exceeded';

    public function label(): string
    {
        return match ($this) {
            self::OnTrack => 'En control',
            self::Warning => 'Cerca del límite',
            self::Exceeded => 'Excedido',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::OnTrack => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
            self::Warning => 'bg-amber-50 text-amber-700 ring-amber-600/20',
            self::Exceeded => 'bg-rose-50 text-rose-700 ring-rose-600/20',
        };
    }

    public function barClasses(): string
    {
        return match ($this) {
            self::OnTrack => 'bg-emerald-500',
            self::Warning => 'bg-amber-500',
            self::Exceeded => 'bg-rose-600',
        };
    }
}
