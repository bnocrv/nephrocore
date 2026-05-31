<?php

namespace App\Modules\Dialysis\Enums;

enum DialysisPrescriptionStatus: string
{
    case Draft = 'draft';
    case Active = 'active';
    case Expired = 'expired';
    case Suspended = 'suspended';
    case Cancelled = 'cancelled';
    case Replaced = 'replaced';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Rascunho',
            self::Active => 'Ativa',
            self::Expired => 'Expirada',
            self::Suspended => 'Suspensa',
            self::Cancelled => 'Cancelada',
            self::Replaced => 'Substituída',
        };
    }
}
