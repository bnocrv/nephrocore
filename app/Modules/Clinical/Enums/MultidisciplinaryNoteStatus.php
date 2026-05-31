<?php

namespace App\Modules\Clinical\Enums;

enum MultidisciplinaryNoteStatus: string
{
    case Draft = 'draft';
    case Finalized = 'finalized';
    case Corrected = 'corrected';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Rascunho',
            self::Finalized => 'Finalizada',
            self::Corrected => 'Corrigida',
            self::Cancelled => 'Cancelada',
        };
    }
}
