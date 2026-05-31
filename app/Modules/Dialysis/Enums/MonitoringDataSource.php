<?php

namespace App\Modules\Dialysis\Enums;

enum MonitoringDataSource: string
{
    case Manual = 'manual';
    case Simulated = 'simulated';
    case MachinePrepared = 'machine_prepared';
    case TdmsPrepared = 'tdms_prepared';

    public function label(): string
    {
        return match ($this) {
            self::Manual => 'Manual',
            self::Simulated => 'Simulado',
            self::MachinePrepared => 'Máquina preparada',
            self::TdmsPrepared => 'TDMS preparado',
        };
    }
}
