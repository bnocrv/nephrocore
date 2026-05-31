<?php

namespace App\Modules\Dialysis\Enums;

enum DialysisMachineStatus: string
{
    case Available = 'available';
    case InUse = 'in_use';
    case Maintenance = 'maintenance';
    case Calibration = 'calibration';
    case Disinfection = 'disinfection';
    case Blocked = 'blocked';
    case Inactive = 'inactive';
    case Retired = 'retired';

    public function label(): string
    {
        return match ($this) {
            self::Available => 'Disponível',
            self::InUse => 'Em uso',
            self::Maintenance => 'Manutenção',
            self::Calibration => 'Calibração',
            self::Disinfection => 'Desinfecção',
            self::Blocked => 'Bloqueada',
            self::Inactive => 'Inativa',
            self::Retired => 'Aposentada',
        };
    }
}
