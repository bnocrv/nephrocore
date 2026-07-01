<?php

namespace App\Modules\InsuranceBilling\Enums;

enum TissGuideType: string
{
    case Consultation = 'consultation';
    case SpSadt = 'sp_sadt';
    case HospitalizationPrepared = 'hospitalization_prepared';
    case HonorariumPrepared = 'honorarium_prepared';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Consultation => 'Consulta', self::SpSadt => 'SP/SADT', self::HospitalizationPrepared => 'Internacao preparada', self::HonorariumPrepared => 'Honorarios preparados', self::Other => 'Outro',
        };
    }
}
