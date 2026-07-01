<?php

namespace App\Modules\Pharmacy\Enums;

enum PharmacyDispensationItemStatus: string
{
    case Pending = 'pending';
    case Separated = 'separated';
    case Dispensed = 'dispensed';
    case Administered = 'administered';
    case Returned = 'returned';
    case Wasted = 'wasted';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pendente',self::Separated => 'Separado',self::Dispensed => 'Dispensado',self::Administered => 'Administrado',self::Returned => 'Devolvido',self::Wasted => 'Perda/descarte',self::Cancelled => 'Cancelado'
        };
    }
}
