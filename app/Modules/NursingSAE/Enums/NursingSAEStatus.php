<?php

namespace App\Modules\NursingSAE\Enums;

enum NursingSAEStatus: string
{
    case Open = 'open';
    case Pending = 'pending';
    case Closed = 'closed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Aberta',self::Pending => 'Pendente',self::Closed => 'Fechada',self::Cancelled => 'Cancelada'
        };
    }
}
