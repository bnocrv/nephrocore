<?php

namespace App\Modules\NursingSAE\Enums;

enum NursingRiskType: string
{
    case Fall = 'fall';
    case PressureInjury = 'pressure_injury';
    case Infection = 'infection';
    case Bleeding = 'bleeding';
    case VascularAccess = 'vascular_access';
    case HemodynamicInstability = 'hemodynamic_instability';

    public function label(): string
    {
        return match ($this) {
            self::Fall => 'Queda',self::PressureInjury => 'Lesão por pressão',self::Infection => 'Infecção',self::Bleeding => 'Sangramento',self::VascularAccess => 'Acesso vascular',self::HemodynamicInstability => 'Instabilidade hemodinâmica'
        };
    }
}
