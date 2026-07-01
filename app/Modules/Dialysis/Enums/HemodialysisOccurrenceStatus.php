<?php

namespace App\Modules\Dialysis\Enums;

enum HemodialysisOccurrenceStatus: string
{
    case Scheduled = 'scheduled';
    case Confirmed = 'confirmed';
    case GeneratedSession = 'generated_session';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case Missed = 'missed';

    public function label(): string
    {
        return match ($this) {
            self::Scheduled => 'Agendada',self::Confirmed => 'Confirmada',self::GeneratedSession => 'Sessão gerada',self::Completed => 'Concluída',self::Cancelled => 'Cancelada',self::Missed => 'Falta'
        };
    }
}
