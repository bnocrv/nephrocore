<?php

namespace App\Modules\Inventory\Enums;

enum InventoryBatchTraceEventType: string
{
    case Received = 'received';
    case Transferred = 'transferred';
    case Reserved = 'reserved';
    case Consumed = 'consumed';
    case Returned = 'returned';
    case Adjusted = 'adjusted';
    case Blocked = 'blocked';
    case Quarantined = 'quarantined';
    case Released = 'released';
    case Disposed = 'disposed';
    case Lost = 'lost';
    case Recalled = 'recalled';
    case RecallClosed = 'recall_closed';

    public function label(): string
    {
        return match ($this) {
            self::Received => 'Entrada recebida', self::Transferred => 'Transferido', self::Reserved => 'Reservado', self::Consumed => 'Consumido', self::Returned => 'Devolvido', self::Adjusted => 'Ajustado', self::Blocked => 'Bloqueado', self::Quarantined => 'Quarentena', self::Released => 'Liberado', self::Disposed => 'Descartado', self::Lost => 'Perda', self::Recalled => 'Recall', self::RecallClosed => 'Recall encerrado'
        };
    }
}
