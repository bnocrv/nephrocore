<?php

namespace App\Modules\InsuranceBilling\Enums;

enum InsuranceGlossAppealStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case Accepted = 'accepted';
    case PartiallyAccepted = 'partially_accepted';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Rascunho', self::Submitted => 'Enviado', self::Accepted => 'Aceito', self::PartiallyAccepted => 'Parcialmente aceito', self::Rejected => 'Rejeitado', self::Cancelled => 'Cancelado',
        };
    }
}
