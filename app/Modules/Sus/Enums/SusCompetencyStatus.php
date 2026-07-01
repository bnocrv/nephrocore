<?php

namespace App\Modules\Sus\Enums;

enum SusCompetencyStatus: string
{
    case Open = 'open';
    case Processing = 'processing';
    case Closed = 'closed';
    case Exported = 'exported';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Aberta',self::Processing => 'Em processamento',self::Closed => 'Fechada',self::Exported => 'Exportada',self::Cancelled => 'Cancelada'
        };
    }
}
