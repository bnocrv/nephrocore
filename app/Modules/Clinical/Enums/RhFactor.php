<?php

namespace App\Modules\Clinical\Enums;

enum RhFactor: string
{
    case Positive = 'positive';
    case Negative = 'negative';

    public function label(): string
    {
        return match ($this) {
            self::Positive => 'Positivo',
            self::Negative => 'Negativo',
        };
    }
}
