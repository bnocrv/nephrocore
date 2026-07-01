<?php

namespace App\Modules\NursingSAE\Enums;

enum NursingInterventionCheckStatus: string
{
    case Pending = 'pending';
    case Done = 'done';
    case NotDone = 'not_done';
    case Postponed = 'postponed';
    case Refused = 'refused';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pendente',self::Done => 'Realizada',self::NotDone => 'Não realizada',self::Postponed => 'Adiada',self::Refused => 'Recusada'
        };
    }
}
