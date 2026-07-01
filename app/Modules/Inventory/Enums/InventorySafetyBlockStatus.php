<?php

namespace App\Modules\Inventory\Enums;

enum InventorySafetyBlockStatus: string
{
    case Active = 'active';
    case Released = 'released';
    case Disposed = 'disposed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Ativo', self::Released => 'Liberado', self::Disposed => 'Descartado', self::Cancelled => 'Cancelado'
        };
    }
}
