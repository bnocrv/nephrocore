<?php

namespace App\Modules\NursingSAE\Enums;

enum NursingCarePlanStatus: string
{
    case Active = 'active';
    case Achieved = 'achieved';
    case Overdue = 'overdue';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Ativo',self::Achieved => 'Alcançado',self::Overdue => 'Vencido',self::Cancelled => 'Cancelado'
        };
    }
}
