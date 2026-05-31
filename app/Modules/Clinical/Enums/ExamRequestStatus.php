<?php

namespace App\Modules\Clinical\Enums;

enum ExamRequestStatus: string
{
    case Draft = 'draft';
    case Requested = 'requested';
    case Collected = 'collected';
    case PartiallyResulted = 'partially_resulted';
    case Resulted = 'resulted';
    case Reviewed = 'reviewed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Rascunho',
            self::Requested => 'Solicitado',
            self::Collected => 'Coletado',
            self::PartiallyResulted => 'Parcialmente resultado',
            self::Resulted => 'Resultado disponível',
            self::Reviewed => 'Revisado',
            self::Cancelled => 'Cancelado',
        };
    }
}
