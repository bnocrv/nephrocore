<?php

namespace App\Modules\Clinical\Enums;

enum MedicalPrescriptionType: string
{
    case Medication = 'medication';
    case Dialysis = 'dialysis';
    case Supportive = 'supportive';
    case Emergency = 'emergency';
    case Discharge = 'discharge';

    public function label(): string
    {
        return match ($this) {
            self::Medication => 'Medicamentosa', self::Dialysis => 'Dialítica preparada', self::Supportive => 'Suporte clínico', self::Emergency => 'Emergência', self::Discharge => 'Alta'
        };
    }
}
