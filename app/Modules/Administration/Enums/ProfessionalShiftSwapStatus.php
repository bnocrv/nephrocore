<?php

namespace App\Modules\Administration\Enums;

enum ProfessionalShiftSwapStatus: string
{
    case Requested = 'requested';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';
    case Completed = 'completed';

    public function label(): string
    {
        return match ($this) {
            self::Requested => 'Solicitada',self::Approved => 'Aprovada',self::Rejected => 'Rejeitada',self::Cancelled => 'Cancelada',self::Completed => 'Concluída'
        };
    }
}
