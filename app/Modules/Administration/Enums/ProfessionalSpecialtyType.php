<?php

namespace App\Modules\Administration\Enums;

enum ProfessionalSpecialtyType: string
{
    case Medical = 'medical';
    case Nursing = 'nursing';
    case Multidisciplinary = 'multidisciplinary';
    case Administrative = 'administrative';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Medical => 'Médica',self::Nursing => 'Enfermagem',self::Multidisciplinary => 'Multidisciplinar',self::Administrative => 'Administrativa',self::Other => 'Outra'
        };
    }
}
