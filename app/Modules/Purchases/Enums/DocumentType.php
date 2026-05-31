<?php

namespace App\Modules\Purchases\Enums;

enum DocumentType: string
{
    case Invoice = 'invoice';
    case Receipt = 'receipt';
    case DeliveryNote = 'delivery_note';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Invoice => 'Nota fiscal',
            self::Receipt => 'Recibo',
            self::DeliveryNote => 'Romaneio',
            self::Other => 'Outro',
        };
    }
}
