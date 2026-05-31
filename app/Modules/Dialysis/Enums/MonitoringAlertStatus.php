<?php

namespace App\Modules\Dialysis\Enums;

enum MonitoringAlertStatus: string
{
    case Open = 'open';
    case Acknowledged = 'acknowledged';
    case Resolved = 'resolved';
    case Dismissed = 'dismissed';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Aberto',
            self::Acknowledged => 'Reconhecido',
            self::Resolved => 'Resolvido',
            self::Dismissed => 'Descartado',
        };
    }
}
