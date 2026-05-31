<?php

namespace App\Modules\Dialysis\Enums;

enum DialysisStationStatus: string
{
    case Available = 'available';
    case Occupied = 'occupied';
    case Maintenance = 'maintenance';
    case Blocked = 'blocked';
    case Inactive = 'inactive';
    case Reserved = 'reserved';

    public function label(): string
    {
        return match ($this) {
            self::Available => 'Disponível',
            self::Occupied => 'Ocupada',
            self::Maintenance => 'Manutenção',
            self::Blocked => 'Bloqueada',
            self::Inactive => 'Inativa',
            self::Reserved => 'Reservada',
        };
    }
}
