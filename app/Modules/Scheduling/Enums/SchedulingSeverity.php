<?php

namespace App\Modules\Scheduling\Enums;

enum SchedulingSeverity: string
{
    case Info = 'info';
    case Warning = 'warning';
    case Blocking = 'blocking';
    case Critical = 'critical';

    public function label(): string
    {
        return match ($this) {
            self::Info => 'Informativo',
            self::Warning => 'Atenção',
            self::Blocking => 'Bloqueante',
            self::Critical => 'Crítico',
        };
    }
}
