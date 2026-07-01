<?php

namespace App\Modules\Administration\Enums;

enum ProfessionalRosterShiftStatus: string
{
    case Scheduled = 'scheduled';
    case Confirmed = 'confirmed';
    case Completed = 'completed';
    case Missed = 'missed';
    case Swapped = 'swapped';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Scheduled => 'Agendado',self::Confirmed => 'Confirmado',self::Completed => 'Concluído',self::Missed => 'Falta',self::Swapped => 'Trocado',self::Cancelled => 'Cancelado'
        };
    }
}
