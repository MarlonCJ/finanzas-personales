<?php

declare(strict_types=1);

namespace App\Enums;

use Carbon\CarbonImmutable;

enum CommitmentScheduleType: string
{
    case Once = 'once';
    case Weekly = 'weekly';
    case Biweekly = 'biweekly';
    case Monthly = 'monthly';
    case CustomDays = 'custom_days';

    public function label(): string
    {
        return match ($this) {
            self::Once => 'Fecha única personalizada',
            self::Weekly => 'Semanal (cada 7 días)',
            self::Biweekly => 'Quincenal (cada 15 días)',
            self::Monthly => 'Mensual (mismo día del mes)',
            self::CustomDays => 'Personalizada (cada N días)',
        };
    }

    public function shortLabel(?int $customDays = null): string
    {
        return match ($this) {
            self::Once => 'Única vez',
            self::Weekly => 'Semanal',
            self::Biweekly => 'Quincenal',
            self::Monthly => 'Mensual',
            self::CustomDays => 'Cada '.max(1, (int) ($customDays ?? 30)).' días',
        };
    }

    public function nextDate(CarbonImmutable $current, ?int $customDays = null): ?CarbonImmutable
    {
        return match ($this) {
            self::Once => null,
            self::Weekly => $current->addWeek(),
            self::Biweekly => $current->addDays(15),
            self::Monthly => $current->addMonthNoOverflow(),
            self::CustomDays => $current->addDays(max(1, (int) ($customDays ?? 30))),
        };
    }
}
