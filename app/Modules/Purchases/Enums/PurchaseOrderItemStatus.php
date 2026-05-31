<?php

namespace App\Modules\Purchases\Enums;

enum PurchaseOrderItemStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case PartiallyReceived = 'partially_received';
    case Received = 'received';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pendente',
            self::Approved => 'Aprovado',
            self::PartiallyReceived => 'Recebido parcialmente',
            self::Received => 'Recebido',
            self::Cancelled => 'Cancelado',
        };
    }
}
