<?php

namespace App\Modules\Inventory\Enums;

enum InventoryTransferStatus: string
{
    case Requested = 'requested';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Requested => 'Solicitada', self::Approved => 'Aprovada', self::Rejected => 'Rejeitada', self::Completed => 'Concluída', self::Cancelled => 'Cancelada'
        };
    }
}
