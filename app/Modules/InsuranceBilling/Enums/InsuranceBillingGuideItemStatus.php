<?php

namespace App\Modules\InsuranceBilling\Enums;

enum InsuranceBillingGuideItemStatus: string
{
    case Pending = 'pending';
    case Validated = 'validated';
    case Billed = 'billed';
    case Paid = 'paid';
    case Glossed = 'glossed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pendente', self::Validated => 'Validado', self::Billed => 'Faturado', self::Paid => 'Pago', self::Glossed => 'Glosado', self::Cancelled => 'Cancelado',
        };
    }
}
