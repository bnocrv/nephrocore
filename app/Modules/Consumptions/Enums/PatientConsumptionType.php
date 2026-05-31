<?php

namespace App\Modules\Consumptions\Enums;

enum PatientConsumptionType: string
{
    case Manual = 'manual';
    case Protocol = 'protocol';
    case Prescription = 'prescription';
    case Automatic = 'automatic';
    case Emergency = 'emergency';

    public function label(): string
    {
        return match ($this) {
            self::Manual => 'Manual',
            self::Protocol => 'Protocolo',
            self::Prescription => 'Prescrição',
            self::Automatic => 'Automático',
            self::Emergency => 'Emergência',
        };
    }
}
