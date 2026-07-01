<?php

namespace App\Modules\Dialysis\Enums;

enum HemodialysisOccurrenceType: string
{
    case Regular = 'regular';
    case Extra = 'extra';
    case Urgent = 'urgent';
    case Replacement = 'replacement';
    case Inpatient = 'inpatient';

    public function label(): string
    {
        return match ($this) {
            self::Regular => 'Regular',self::Extra => 'Extra',self::Urgent => 'Urgente',self::Replacement => 'Reposição',self::Inpatient => 'Internado'
        };
    }
}
