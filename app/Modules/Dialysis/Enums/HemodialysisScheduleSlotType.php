<?php

namespace App\Modules\Dialysis\Enums;

enum HemodialysisScheduleSlotType: string
{
    case Fixed = 'fixed';
    case Extra = 'extra';
    case Urgent = 'urgent';
    case Temporary = 'temporary';
    case Inpatient = 'inpatient';

    public function label(): string
    {
        return match ($this) {
            self::Fixed => 'Fixo',self::Extra => 'Extra',self::Urgent => 'Urgente',self::Temporary => 'Temporário',self::Inpatient => 'Internado'
        };
    }
}
