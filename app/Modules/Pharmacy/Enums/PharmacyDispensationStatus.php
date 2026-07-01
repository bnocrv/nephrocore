<?php

namespace App\Modules\Pharmacy\Enums;

enum PharmacyDispensationStatus: string
{
    case Requested = 'requested';
    case Separated = 'separated';
    case Dispensed = 'dispensed';
    case Delivered = 'delivered';
    case PartiallyReturned = 'partially_returned';
    case Returned = 'returned';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Requested => 'Solicitada',self::Separated => 'Separada',self::Dispensed => 'Dispensada',self::Delivered => 'Entregue',self::PartiallyReturned => 'Devolvida parcialmente',self::Returned => 'Devolvida',self::Cancelled => 'Cancelada'
        };
    }
}
