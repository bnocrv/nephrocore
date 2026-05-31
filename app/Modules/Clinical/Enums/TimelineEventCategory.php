<?php

namespace App\Modules\Clinical\Enums;

enum TimelineEventCategory: string
{
    case Clinical = 'clinical';
    case Operational = 'operational';
    case Administrative = 'administrative';
    case Financial = 'financial';
    case Compliance = 'compliance';
    case Nursing = 'nursing';
    case Medical = 'medical';

    public function label(): string
    {
        return match ($this) {
            self::Clinical => 'Clínico',
            self::Operational => 'Operacional',
            self::Administrative => 'Administrativo',
            self::Financial => 'Financeiro',
            self::Compliance => 'Compliance',
            self::Nursing => 'Enfermagem',
            self::Medical => 'Médico',
        };
    }
}
