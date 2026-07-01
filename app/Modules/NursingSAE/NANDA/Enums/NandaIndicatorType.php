<?php

namespace App\Modules\NursingSAE\NANDA\Enums;

enum NandaIndicatorType: string
{
    case DefiningCharacteristic = 'defining_characteristic';
    case RelatedFactor = 'related_factor';
    case RiskFactor = 'risk_factor';
    case RiskPopulation = 'risk_population';
    case AssociatedCondition = 'associated_condition';

    public function label(): string
    {
        return match ($this) {
            self::DefiningCharacteristic => 'Característica definidora',self::RelatedFactor => 'Fator relacionado',self::RiskFactor => 'Fator de risco',self::RiskPopulation => 'População de risco',self::AssociatedCondition => 'Condição associada'
        };
    }
}
