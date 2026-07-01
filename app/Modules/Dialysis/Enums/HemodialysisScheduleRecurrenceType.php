<?php

namespace App\Modules\Dialysis\Enums;

enum HemodialysisScheduleRecurrenceType: string
{
    case Weekly = 'weekly';
    case Custom = 'custom';
    case Temporary = 'temporary';
    case Single = 'single';

    public function label(): string
    {
        return match ($this) {
            self::Weekly => 'Semanal',self::Custom => 'Personalizada',self::Temporary => 'Temporária',self::Single => 'Única'
        };
    }
}
