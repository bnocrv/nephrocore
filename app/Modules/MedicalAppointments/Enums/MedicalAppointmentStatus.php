<?php

namespace App\Modules\MedicalAppointments\Enums;

enum MedicalAppointmentStatus: string
{
    case Scheduled = 'scheduled';
    case Confirmed = 'confirmed';
    case CheckedIn = 'checked_in';
    case InProgress = 'in_progress';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case NoShow = 'no_show';
    case Rescheduled = 'rescheduled';

    public function label(): string
    {
        return match ($this) {
            self::Scheduled => 'Agendada',
            self::Confirmed => 'Confirmada',
            self::CheckedIn => 'Check-in',
            self::InProgress => 'Em atendimento',
            self::Completed => 'Concluída',
            self::Cancelled => 'Cancelada',
            self::NoShow => 'Falta',
            self::Rescheduled => 'Reagendada',
        };
    }
}
