<?php

namespace App\Modules\Sus\Enums;

enum SusGlossStatus: string
{
    case Open = 'open';
    case UnderReview = 'under_review';
    case Resolved = 'resolved';
    case Accepted = 'accepted';
    case Contested = 'contested';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Aberta',self::UnderReview => 'Em revisão',self::Resolved => 'Resolvida',self::Accepted => 'Aceita',self::Contested => 'Contestada'
        };
    }
}
