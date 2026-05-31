<?php

namespace App\Modules\Dialysis\Enums;

enum DialysisRoomStatus: string
{
    case Operational = 'operational';
    case Maintenance = 'maintenance';
    case Inactive = 'inactive';
    case Restricted = 'restricted';

    public function label(): string
    {
        return match ($this) {
            self::Operational => 'Operacional',
            self::Maintenance => 'Manutenção',
            self::Inactive => 'Inativa',
            self::Restricted => 'Restrita',
        };
    }
}
