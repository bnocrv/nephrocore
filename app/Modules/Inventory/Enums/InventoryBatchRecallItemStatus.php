<?php

namespace App\Modules\Inventory\Enums;

enum InventoryBatchRecallItemStatus: string
{
    case Pending = 'pending';
    case Located = 'located';
    case PartiallyConsumed = 'partially_consumed';
    case FullyConsumed = 'fully_consumed';
    case Quarantined = 'quarantined';
    case Disposed = 'disposed';
    case Released = 'released';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pendente', self::Located => 'Localizado', self::PartiallyConsumed => 'Parcialmente consumido', self::FullyConsumed => 'Totalmente consumido', self::Quarantined => 'Quarentena', self::Disposed => 'Descartado', self::Released => 'Liberado'
        };
    }
}
