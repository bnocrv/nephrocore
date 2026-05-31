<?php

namespace App\Modules\Purchases\Enums;

enum PurchaseReceiptStatus: string
{
    case Draft = 'draft';
    case Posted = 'posted';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Rascunho',
            self::Posted => 'Lançado',
            self::Cancelled => 'Cancelado',
        };
    }
}
