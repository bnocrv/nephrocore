<?php

namespace App\Modules\Inventory\Enums;

enum InventoryCountStatus: string
{
    case Pending = 'pending';
    case Counted = 'counted';
    case Adjusted = 'adjusted';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pendente', self::Counted => 'Contado', self::Adjusted => 'Ajustado', self::Cancelled => 'Cancelado'
        };
    }
}
