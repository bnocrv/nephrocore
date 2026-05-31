<?php

namespace App\Modules\Dialysis\Enums;

enum DialysisRiskLevel: string
{
    case Low = 'low';
    case Moderate = 'moderate';
    case High = 'high';
    case Critical = 'critical';
    case InsufficientData = 'insufficient_data';

    public function label(): string
    {
        return match ($this) {
            self::Low => 'Baixo',
            self::Moderate => 'Moderado',
            self::High => 'Alto',
            self::Critical => 'Crítico',
            self::InsufficientData => 'Dados insuficientes',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Low => 'emerald',
            self::Moderate => 'amber',
            self::High => 'orange',
            self::Critical => 'red',
            self::InsufficientData => 'slate',
        };
    }

    public function severity(): int
    {
        return match ($this) {
            self::Low => 1,
            self::Moderate => 2,
            self::High => 3,
            self::Critical => 4,
            self::InsufficientData => 0,
        };
    }
}
