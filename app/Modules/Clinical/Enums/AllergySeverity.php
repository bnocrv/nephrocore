<?php

namespace App\Modules\Clinical\Enums;

enum AllergySeverity: string
{
    case Low = 'low';
    case Moderate = 'moderate';
    case Severe = 'severe';
    case Anaphylactic = 'anaphylactic';

    public function label(): string
    {
        return match ($this) {
            self::Low => 'Baixa',
            self::Moderate => 'Moderada',
            self::Severe => 'Grave',
            self::Anaphylactic => 'Anafilática',
        };
    }
}
