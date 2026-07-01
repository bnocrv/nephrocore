<?php

namespace App\Modules\Dialysis\Enums;

enum HemodialysisScheduleStatus: string
{
    case Active = 'active';
    case Paused = 'paused';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Ativa',self::Paused => 'Pausada',self::Cancelled => 'Cancelada'
        };
    }
}
