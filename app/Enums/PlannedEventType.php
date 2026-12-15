<?php

declare(strict_types=1);

namespace App\Enums;

enum PlannedEventType: string
{
    case Festivity = 'festivity';
    case Bill = 'bill';
    case Purchase = 'purchase';
    case Travel = 'travel';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Festivity => 'Festividad / Celebración',
            self::Bill => 'Pago o impuesto programado',
            self::Purchase => 'Compra planeada',
            self::Travel => 'Viaje / Vacaciones',
            self::Other => 'Otro gasto planeado',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Festivity => 'bg-pink-50 text-pink-700 ring-pink-600/20',
            self::Bill => 'bg-amber-50 text-amber-700 ring-amber-600/20',
            self::Purchase => 'bg-sky-50 text-sky-700 ring-sky-600/20',
            self::Travel => 'bg-violet-50 text-violet-700 ring-violet-600/20',
            self::Other => 'bg-slate-100 text-slate-700 ring-slate-500/20',
        };
    }
}
