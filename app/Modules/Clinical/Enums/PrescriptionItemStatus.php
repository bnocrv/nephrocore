<?php

namespace App\Modules\Clinical\Enums;

enum PrescriptionItemStatus: string
{
    case Active = 'active';
    case Suspended = 'suspended';
    case Cancelled = 'cancelled';
    case Completed = 'completed';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Ativo', self::Suspended => 'Suspenso', self::Cancelled => 'Cancelado', self::Completed => 'Concluído'
        };
    }
}
