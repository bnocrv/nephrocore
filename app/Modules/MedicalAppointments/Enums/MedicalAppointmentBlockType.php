<?php

namespace App\Modules\MedicalAppointments\Enums;

enum MedicalAppointmentBlockType: string
{
    case Unavailable = 'unavailable';
    case Meeting = 'meeting';
    case Vacation = 'vacation';
    case Procedure = 'procedure';
    case Maintenance = 'maintenance';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Unavailable => 'Indisponível',
            self::Meeting => 'Reunião',
            self::Vacation => 'Férias',
            self::Procedure => 'Procedimento',
            self::Maintenance => 'Manutenção',
            self::Other => 'Outro',
        };
    }
}
