<?php

namespace App\Modules\Scheduling\Enums;

enum SchedulingSuggestionStatus: string
{
    case Generated = 'generated';
    case Accepted = 'accepted';
    case Rejected = 'rejected';
    case Expired = 'expired';

    public function label(): string
    {
        return match ($this) {
            self::Generated => 'Gerada',
            self::Accepted => 'Aceita',
            self::Rejected => 'Rejeitada',
            self::Expired => 'Expirada',
        };
    }
}
