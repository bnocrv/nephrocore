<?php

namespace App\Modules\Clinical\Enums;

enum RiskFactorType: string
{
    case Smoker = 'smoker';
    case ExSmoker = 'ex_smoker';
    case Alcoholism = 'alcoholism';
    case Sedentary = 'sedentary';
    case Obesity = 'obesity';
    case FallRisk = 'fall_risk';
    case InfectionRisk = 'infection_risk';
    case CardiovascularRisk = 'cardiovascular_risk';
    case SuicideRisk = 'suicide_risk';
    case BleedingRisk = 'bleeding_risk';
    case ThrombosisRisk = 'thrombosis_risk';
    case Isolation = 'isolation';
    case Immunosuppression = 'immunosuppression';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Smoker => 'Tabagista',
            self::ExSmoker => 'Ex-tabagista',
            self::Alcoholism => 'Alcoolismo',
            self::Sedentary => 'Sedentarismo',
            self::Obesity => 'Obesidade',
            self::FallRisk => 'Risco de queda',
            self::InfectionRisk => 'Risco infeccioso',
            self::CardiovascularRisk => 'Risco cardiovascular',
            self::SuicideRisk => 'Risco de suicídio',
            self::BleedingRisk => 'Risco de sangramento',
            self::ThrombosisRisk => 'Risco de trombose',
            self::Isolation => 'Isolamento',
            self::Immunosuppression => 'Imunossupressão',
            self::Other => 'Outro',
        };
    }
}
