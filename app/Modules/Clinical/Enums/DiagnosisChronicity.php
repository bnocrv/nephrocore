<?php

namespace App\Modules\Clinical\Enums;

enum DiagnosisChronicity: string
{
    case Acute = 'acute';
    case Chronic = 'chronic';
    case Recurrent = 'recurrent';
    case Unknown = 'unknown';

    public function label(): string
    {
        return match ($this) {
            self::Acute => 'Agudo',
            self::Chronic => 'Crônico',
            self::Recurrent => 'Recorrente',
            self::Unknown => 'Indefinido',
        };
    }
}
