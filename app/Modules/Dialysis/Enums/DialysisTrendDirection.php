<?php

namespace App\Modules\Dialysis\Enums;

enum DialysisTrendDirection: string
{
    case Improving = 'improving';
    case Stable = 'stable';
    case Worsening = 'worsening';
    case InsufficientData = 'insufficient_data';

    public function label(): string
    {
        return match ($this) {
            self::Improving => 'Melhorando',
            self::Stable => 'Estável',
            self::Worsening => 'Piorando',
            self::InsufficientData => 'Dados insuficientes',
        };
    }

    public function arrow(): string
    {
        return match ($this) {
            self::Improving => 'up-right',
            self::Stable => 'minus',
            self::Worsening => 'down-right',
            self::InsufficientData => 'circle',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Improving => 'emerald',
            self::Stable => 'blue',
            self::Worsening => 'red',
            self::InsufficientData => 'slate',
        };
    }
}
