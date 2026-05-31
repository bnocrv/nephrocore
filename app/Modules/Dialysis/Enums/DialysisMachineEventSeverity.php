<?php

namespace App\Modules\Dialysis\Enums;

enum DialysisMachineEventSeverity: string
{
    case Info = 'info';
    case Warning = 'warning';
    case Critical = 'critical';

    public function label(): string
    {
        return match ($this) {
            self::Info => 'Informativo',
            self::Warning => 'Atenção',
            self::Critical => 'Crítico',
        };
    }
}
