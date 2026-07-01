<?php

namespace App\Modules\Inventory\Enums;

enum InventoryBatchStatus: string
{
    case Available = 'available';
    case Reserved = 'reserved';
    case Expired = 'expired';
    case Quarantined = 'quarantined';
    case Depleted = 'depleted';
    case Blocked = 'blocked';

    public function label(): string
    {
        return match ($this) {
            self::Available => 'Disponível', self::Reserved => 'Reservado', self::Expired => 'Vencido', self::Quarantined => 'Quarentena', self::Depleted => 'Esgotado', self::Blocked => 'Bloqueado'
        };
    }
}
