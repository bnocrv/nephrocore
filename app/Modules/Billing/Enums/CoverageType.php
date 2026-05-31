<?php

namespace App\Modules\Billing\Enums;

enum CoverageType: string
{
    case Outpatient = 'outpatient';
    case Inpatient = 'inpatient';
    case Full = 'full';
    case EmergencyOnly = 'emergency_only';
    case Dialysis = 'dialysis';

    public function label(): string
    {
        return match ($this) {
            self::Outpatient => 'Ambulatorial',
            self::Inpatient => 'Hospitalar',
            self::Full => 'Completa',
            self::EmergencyOnly => 'Somente emergência',
            self::Dialysis => 'Hemodiálise',
        };
    }
}
