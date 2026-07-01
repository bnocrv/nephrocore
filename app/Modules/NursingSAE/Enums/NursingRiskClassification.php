<?php

namespace App\Modules\NursingSAE\Enums;

enum NursingRiskClassification: string
{
    case Low = 'low';
    case Moderate = 'moderate';
    case High = 'high';
    case Critical = 'critical';

    public function label(): string
    {
        return match ($this) {
            self::Low => 'Baixo',self::Moderate => 'Moderado',self::High => 'Alto',self::Critical => 'Crítico'
        };
    }
}
