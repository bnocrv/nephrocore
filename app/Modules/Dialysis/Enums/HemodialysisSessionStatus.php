<?php

namespace App\Modules\Dialysis\Enums;

enum HemodialysisSessionStatus: string
{
    case Scheduled = 'scheduled';
    case Waiting = 'waiting';
    case InProgress = 'in_progress';
    case Paused = 'paused';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case Interrupted = 'interrupted';

    public function label(): string
    {
        return match ($this) {
            self::Scheduled => 'Agendada',
            self::Waiting => 'Aguardando',
            self::InProgress => 'Em andamento',
            self::Paused => 'Pausada',
            self::Completed => 'Concluída',
            self::Cancelled => 'Cancelada',
            self::Interrupted => 'Interrompida',
        };
    }
}
