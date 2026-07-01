<?php

namespace App\Modules\Administration\Enums;

enum ProfessionalRosterType: string
{
    case Medical = 'medical';
    case Nursing = 'nursing';
    case Multidisciplinary = 'multidisciplinary';
    case DialysisOperation = 'dialysis_operation';
    case Administrative = 'administrative';
    case Mixed = 'mixed';

    public function label(): string
    {
        return match ($this) {
            self::Medical => 'Médica',self::Nursing => 'Enfermagem',self::Multidisciplinary => 'Multidisciplinar',self::DialysisOperation => 'Operação HD',self::Administrative => 'Administrativa',self::Mixed => 'Mista'
        };
    }
}
