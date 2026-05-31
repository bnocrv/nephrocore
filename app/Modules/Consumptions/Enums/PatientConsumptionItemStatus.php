<?php

namespace App\Modules\Consumptions\Enums;

enum PatientConsumptionItemStatus: string
{
    case Pending = 'pending';
    case Consumed = 'consumed';
    case Returned = 'returned';
    case Wasted = 'wasted';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pendente',
            self::Consumed => 'Consumido',
            self::Returned => 'Devolvido',
            self::Wasted => 'Perdido',
            self::Cancelled => 'Cancelado',
        };
    }
}
