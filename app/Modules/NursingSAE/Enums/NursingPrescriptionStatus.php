<?php

namespace App\Modules\NursingSAE\Enums;

enum NursingPrescriptionStatus: string
{
    case Active = 'active';
    case Suspended = 'suspended';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Ativa',self::Suspended => 'Suspensa',self::Completed => 'Concluída',self::Cancelled => 'Cancelada'
        };
    }
}
