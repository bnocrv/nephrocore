<?php

namespace App\Modules\InsuranceBilling\Enums;

enum InsuranceGlossStatus: string
{
    case Open = 'open';
    case UnderReview = 'under_review';
    case Appealed = 'appealed';
    case Accepted = 'accepted';
    case Reversed = 'reversed';
    case Resolved = 'resolved';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Aberta', self::UnderReview => 'Em revisao', self::Appealed => 'Recorrida', self::Accepted => 'Aceita', self::Reversed => 'Revertida', self::Resolved => 'Resolvida', self::Cancelled => 'Cancelada',
        };
    }
}
