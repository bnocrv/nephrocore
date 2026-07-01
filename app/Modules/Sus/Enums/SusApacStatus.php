<?php

namespace App\Modules\Sus\Enums;

enum SusApacStatus: string
{
    case Draft = 'draft';
    case Active = 'active';
    case PartiallyUsed = 'partially_used';
    case Completed = 'completed';
    case Expired = 'expired';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Rascunho',self::Active => 'Ativa',self::PartiallyUsed => 'Parcialmente utilizada',self::Completed => 'Concluída',self::Expired => 'Expirada',self::Cancelled => 'Cancelada'
        };
    }
}
