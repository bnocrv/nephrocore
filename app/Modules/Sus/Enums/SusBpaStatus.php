<?php

namespace App\Modules\Sus\Enums;

enum SusBpaStatus: string
{
    case Draft = 'draft';
    case Generated = 'generated';
    case Exported = 'exported';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Rascunho',self::Generated => 'Gerado',self::Exported => 'Exportado',self::Cancelled => 'Cancelado'
        };
    }
}
