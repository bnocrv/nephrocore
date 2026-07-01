<?php

namespace App\Modules\Inventory\Enums;

enum InventoryBatchRecallStatus: string
{
    case Open = 'open';
    case Investigating = 'investigating';
    case Quarantining = 'quarantining';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Aberto', self::Investigating => 'Em investigação', self::Quarantining => 'Em quarentena', self::Completed => 'Concluído', self::Cancelled => 'Cancelado'
        };
    }
}
