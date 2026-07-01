<?php

namespace App\Modules\Clinical\Enums;

enum DurationUnit: string
{
    case Hours = 'hours';
    case Days = 'days';
    case Weeks = 'weeks';
    case Months = 'months';

    public function label(): string
    {
        return match ($this) {
            self::Hours => 'Horas', self::Days => 'Dias', self::Weeks => 'Semanas', self::Months => 'Meses'
        };
    }
}
