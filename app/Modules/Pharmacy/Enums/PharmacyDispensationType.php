<?php

namespace App\Modules\Pharmacy\Enums;

enum PharmacyDispensationType: string
{
    case Prescription = 'prescription';
    case HemodialysisSession = 'hemodialysis_session';
    case Emergency = 'emergency';
    case Replacement = 'replacement';
    case Discharge = 'discharge';

    public function label(): string
    {
        return match ($this) {
            self::Prescription => 'Prescrição',self::HemodialysisSession => 'Sessão HD',self::Emergency => 'Emergência',self::Replacement => 'Reposição',self::Discharge => 'Alta'
        };
    }
}
