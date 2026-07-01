<?php

namespace App\Modules\Clinical\Enums;

enum MedicalPrescriptionStatus: string
{
    case Draft = 'draft';
    case Finalized = 'finalized';
    case Suspended = 'suspended';
    case Cancelled = 'cancelled';
    case Completed = 'completed';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Rascunho', self::Finalized => 'Finalizada', self::Suspended => 'Suspensa', self::Cancelled => 'Cancelada', self::Completed => 'Concluída'
        };
    }
}
