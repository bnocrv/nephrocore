<?php

namespace App\Modules\Dialysis\Enums;

enum UfStatus: string
{
    case NotCalculated = 'not_calculated';
    case Achieved = 'achieved';
    case NotAchieved = 'not_achieved';
    case Exceeded = 'exceeded';
    case Borderline = 'borderline';

    public function label(): string
    {
        return match ($this) {
            self::NotCalculated => 'Não calculada',
            self::Achieved => 'Meta atingida',
            self::NotAchieved => 'Meta não atingida',
            self::Exceeded => 'Excedida',
            self::Borderline => 'Limítrofe',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Achieved => 'emerald',
            self::Borderline => 'amber',
            self::NotAchieved, self::Exceeded => 'red',
            self::NotCalculated => 'slate',
        };
    }
}
