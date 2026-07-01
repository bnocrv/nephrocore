<?php

namespace App\Modules\Pharmacy\Enums;

enum MedicationReconciliationStatus: string
{
    case Draft = 'draft';
    case Completed = 'completed';
    case PendingReview = 'pending_review';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Rascunho',self::Completed => 'Concluída',self::PendingReview => 'Pendente revisão',self::Cancelled => 'Cancelada'
        };
    }
}
