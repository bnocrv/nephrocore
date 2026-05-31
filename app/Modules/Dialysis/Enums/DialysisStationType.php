<?php

namespace App\Modules\Dialysis\Enums;

enum DialysisStationType: string
{
    case Chair = 'chair';
    case Bed = 'bed';
    case EmergencyStation = 'emergency_station';
    case IsolationStation = 'isolation_station';

    public function label(): string
    {
        return match ($this) {
            self::Chair => 'Poltrona',
            self::Bed => 'Leito',
            self::EmergencyStation => 'Posição de emergência',
            self::IsolationStation => 'Posição de isolamento',
        };
    }
}
