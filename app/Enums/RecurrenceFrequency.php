<?php

declare(strict_types=1);

namespace App\Enums;

use Carbon\CarbonImmutable;

enum RecurrenceFrequency: string
{
    case Daily = 'daily';
    case Weekly = 'weekly';
    case Biweekly = 'biweekly';
    case Monthly = 'monthly';
    case Yearly = 'yearly';

    public function label(): string
    {
        return match ($this) {
            self::Daily => 'Diaria',
            self::Weekly => 'Semanal',
            self::Biweekly => 'Quincenal',
            self::Monthly => 'Mensual',
            self::Yearly => 'Anual',
        };
    }

    public function advanceDate(CarbonImmutable $date): CarbonImmutable
    {
        return match ($this) {
            self::Daily => $date->addDay(),
            self::Weekly => $date->addWeek(),
            self::Biweekly => $date->addDays(15),
            self::Monthly => $date->addMonthNoOverflow(),
            self::Yearly => $date->addYearNoOverflow(),
        };
    }

    /**
     * Factor aproximado mensual para estimar compromisos fijos del mes.
     */
    public function monthlyMultiplier(): float
    {
        return match ($this) {
            self::Daily => 30.0,
            self::Weekly => 4.33,
            self::Biweekly => 2.0,
            self::Monthly => 1.0,
            self::Yearly => 1.0 / 12.0,
        };
    }
}
