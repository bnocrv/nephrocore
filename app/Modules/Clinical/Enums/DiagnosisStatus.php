<?php

namespace App\Modules\Clinical\Enums;

enum DiagnosisStatus: string
{
    case Suspected = 'suspected';
    case Confirmed = 'confirmed';
    case RuledOut = 'ruled_out';
    case Resolved = 'resolved';
    case Inactive = 'inactive';
    case Monitoring = 'monitoring';

    public function label(): string
    {
        return match ($this) {
            self::Suspected => 'Suspeito',
            self::Confirmed => 'Confirmado',
            self::RuledOut => 'Descartado',
            self::Resolved => 'Resolvido',
            self::Inactive => 'Inativo',
            self::Monitoring => 'Em monitoramento',
        };
    }
}
