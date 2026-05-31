<?php

namespace App\Modules\NursingChecklists\Enums;

enum NursingChecklistRunStatus: string
{
    case Pending = 'pending';
    case InProgress = 'in_progress';
    case Completed = 'completed';
    case Blocked = 'blocked';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pendente',
            self::InProgress => 'Em execução',
            self::Completed => 'Concluído',
            self::Blocked => 'Bloqueado',
            self::Cancelled => 'Cancelado',
        };
    }
}
