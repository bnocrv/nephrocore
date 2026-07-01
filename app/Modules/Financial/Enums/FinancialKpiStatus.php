<?php

namespace App\Modules\Financial\Enums;

enum FinancialKpiStatus: string
{
    case Good = 'good';
    case Attention = 'attention';
    case Critical = 'critical';
    case Neutral = 'neutral';

    public function label(): string
    {
        return match ($this) {
            self::Good => 'Bom',self::Attention => 'Atenção',self::Critical => 'Crítico',self::Neutral => 'Neutro'
        };
    }
}
