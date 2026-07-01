<?php

namespace App\Modules\Dialysis\Enums;

enum HemodialysisScheduleBlockType: string
{
    case Maintenance = 'maintenance';
    case RoomUnavailable = 'room_unavailable';
    case StationUnavailable = 'station_unavailable';
    case MachineUnavailable = 'machine_unavailable';
    case Holiday = 'holiday';
    case Operational = 'operational';

    public function label(): string
    {
        return match ($this) {
            self::Maintenance => 'Manutenção',self::RoomUnavailable => 'Sala indisponível',self::StationUnavailable => 'Cadeira indisponível',self::MachineUnavailable => 'Máquina indisponível',self::Holiday => 'Feriado',self::Operational => 'Operacional'
        };
    }
}
