<?php

namespace App\Modules\Clinical\Enums;

enum PatientDocumentConfidentiality: string
{
    case Normal = 'normal';
    case Restricted = 'restricted';
    case Sensitive = 'sensitive';

    public function label(): string
    {
        return match ($this) {
            self::Normal => 'Normal',
            self::Restricted => 'Restrito',
            self::Sensitive => 'Sensível',
        };
    }
}
