<?php

namespace App\Modules\Clinical\Enums;

enum ClinicalConditionSeverity: string
{
    case Mild = 'mild';
    case Moderate = 'moderate';
    case Severe = 'severe';
    case Critical = 'critical';

    public function label(): string
    {
        return match ($this) {
            self::Mild => 'Leve',
            self::Moderate => 'Moderada',
            self::Severe => 'Grave',
            self::Critical => 'Crítica',
        };
    }
}
