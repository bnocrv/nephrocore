<?php

namespace App\Modules\Consumptions\Enums;

enum PatientConsumptionStatus: string
{
    case Draft = 'draft';
    case PendingValidation = 'pending_validation';
    case Confirmed = 'confirmed';
    case PartiallyReturned = 'partially_returned';
    case Returned = 'returned';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Rascunho',
            self::PendingValidation => 'Pendente de validação',
            self::Confirmed => 'Confirmado',
            self::PartiallyReturned => 'Parcialmente devolvido',
            self::Returned => 'Devolvido',
            self::Cancelled => 'Cancelado',
        };
    }
}
