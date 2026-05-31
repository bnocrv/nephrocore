<?php

namespace App\Modules\Clinical\Enums;

enum TimelineEventVisibility: string
{
    case Normal = 'normal';
    case Restricted = 'restricted';
    case Confidential = 'confidential';

    public function label(): string
    {
        return match ($this) {
            self::Normal => 'Normal',
            self::Restricted => 'Restrito',
            self::Confidential => 'Confidencial',
        };
    }
}
