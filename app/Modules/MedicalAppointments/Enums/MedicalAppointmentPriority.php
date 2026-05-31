<?php

namespace App\Modules\MedicalAppointments\Enums;

enum MedicalAppointmentPriority: string
{
    case Routine = 'routine';
    case Priority = 'priority';
    case Urgent = 'urgent';

    public function label(): string
    {
        return match ($this) {
            self::Routine => 'Rotina',
            self::Priority => 'Prioritária',
            self::Urgent => 'Urgente',
        };
    }
}
