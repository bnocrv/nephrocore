<?php

namespace App\Modules\Clinical\Enums;

enum ExamItemStatus: string
{
    case Pending = 'pending';
    case Collected = 'collected';
    case Resulted = 'resulted';
    case Reviewed = 'reviewed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pendente',
            self::Collected => 'Coletado',
            self::Resulted => 'Resultado lançado',
            self::Reviewed => 'Revisado',
            self::Cancelled => 'Cancelado',
        };
    }
}
