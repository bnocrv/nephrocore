<?php

namespace App\Modules\Dialysis\Enums;

enum HemodialysisIncidentStatus: string
{
    case Open = 'open';
    case Monitoring = 'monitoring';
    case Resolved = 'resolved';
    case Referred = 'referred';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Aberta', self::Monitoring => 'Em monitoramento', self::Resolved => 'Resolvida', self::Referred => 'Encaminhada'
        };
    }
}
