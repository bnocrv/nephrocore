<?php

namespace App\Modules\Dialysis\Enums;

enum SessionPrescriptionStatus: string
{
    case Applied = 'applied';
    case Overridden = 'overridden';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Applied => 'Aplicada',
            self::Overridden => 'Aplicada com ajuste',
            self::Cancelled => 'Cancelada',
        };
    }
}
