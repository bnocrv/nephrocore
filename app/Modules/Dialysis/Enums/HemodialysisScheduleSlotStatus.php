<?php

namespace App\Modules\Dialysis\Enums;

enum HemodialysisScheduleSlotStatus: string
{
    case Available = 'available';
    case Reserved = 'reserved';
    case Occupied = 'occupied';
    case Blocked = 'blocked';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Available => 'Disponível',self::Reserved => 'Reservado',self::Occupied => 'Ocupado',self::Blocked => 'Bloqueado',self::Cancelled => 'Cancelado'
        };
    }
}
