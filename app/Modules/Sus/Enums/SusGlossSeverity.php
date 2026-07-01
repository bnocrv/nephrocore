<?php

namespace App\Modules\Sus\Enums;

enum SusGlossSeverity: string
{
    case Low = 'low';
    case Moderate = 'moderate';
    case High = 'high';
    case Critical = 'critical';

    public function label(): string
    {
        return match ($this) {
            self::Low => 'Baixa',self::Moderate => 'Moderada',self::High => 'Alta',self::Critical => 'Crítica'
        };
    }
}
