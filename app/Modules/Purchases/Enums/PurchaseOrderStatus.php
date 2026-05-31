<?php

namespace App\Modules\Purchases\Enums;

enum PurchaseOrderStatus: string
{
    case Draft = 'draft';
    case PendingApproval = 'pending_approval';
    case Approved = 'approved';
    case PartiallyReceived = 'partially_received';
    case Received = 'received';
    case Cancelled = 'cancelled';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Rascunho',
            self::PendingApproval => 'Aguardando aprovação',
            self::Approved => 'Aprovado',
            self::PartiallyReceived => 'Recebido parcialmente',
            self::Received => 'Recebido',
            self::Cancelled => 'Cancelado',
            self::Closed => 'Encerrado',
        };
    }
}
