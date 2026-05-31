<?php

namespace App\Modules\Dialysis\Enums;

enum HemodialysisSessionShift: string
{
    case Morning = 'morning';
    case Afternoon = 'afternoon';
    case Evening = 'evening';
    case Night = 'night';

    public function label(): string
    {
        return match ($this) {
            self::Morning => 'Manhã',
            self::Afternoon => 'Tarde',
            self::Evening => 'Noite',
            self::Night => 'Madrugada',
        };
    }
}
