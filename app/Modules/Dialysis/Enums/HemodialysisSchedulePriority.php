<?php

namespace App\Modules\Dialysis\Enums;

enum HemodialysisSchedulePriority: string
{
    case Routine = 'routine';
    case Priority = 'priority';
    case Urgent = 'urgent';

    public function label(): string
    {
        return match ($this) {
            self::Routine => 'Rotina',self::Priority => 'Prioridade',self::Urgent => 'Urgente'
        };
    }
}
