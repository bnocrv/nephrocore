<?php

namespace App\Modules\Inventory\Enums;

enum InventoryBatchTraceEventStatus: string
{
    case Registered = 'registered';
    case Confirmed = 'confirmed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Registered => 'Registrado', self::Confirmed => 'Confirmado', self::Cancelled => 'Cancelado'
        };
    }
}
