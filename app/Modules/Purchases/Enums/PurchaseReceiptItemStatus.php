<?php

namespace App\Modules\Purchases\Enums;

enum PurchaseReceiptItemStatus: string
{
    case Pending = 'pending';
    case Accepted = 'accepted';
    case Rejected = 'rejected';
    case Quarantined = 'quarantined';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pendente',
            self::Accepted => 'Aceito',
            self::Rejected => 'Rejeitado',
            self::Quarantined => 'Quarentena',
        };
    }
}
