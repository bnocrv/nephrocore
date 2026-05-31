<?php

namespace App\Modules\Clinical\Enums;

enum ClinicalConditionStatus: string
{
    case Active = 'active';
    case Controlled = 'controlled';
    case Monitoring = 'monitoring';
    case Resolved = 'resolved';
    case Inactive = 'inactive';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Ativa',
            self::Controlled => 'Controlada',
            self::Monitoring => 'Em monitoramento',
            self::Resolved => 'Resolvida',
            self::Inactive => 'Inativa',
        };
    }
}
