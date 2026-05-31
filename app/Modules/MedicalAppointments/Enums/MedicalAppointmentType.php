<?php

namespace App\Modules\MedicalAppointments\Enums;

enum MedicalAppointmentType: string
{
    case FirstVisit = 'first_visit';
    case FollowUp = 'follow_up';
    case Urgent = 'urgent';
    case Return = 'return';
    case TelehealthPrepared = 'telehealth_prepared';
    case Administrative = 'administrative';
    case PreDialysis = 'pre_dialysis';
    case PostDialysis = 'post_dialysis';

    public function label(): string
    {
        return match ($this) {
            self::FirstVisit => 'Primeira consulta',
            self::FollowUp => 'Acompanhamento',
            self::Urgent => 'Urgente',
            self::Return => 'Retorno',
            self::TelehealthPrepared => 'Teleatendimento preparado',
            self::Administrative => 'Administrativa',
            self::PreDialysis => 'Pré-diálise',
            self::PostDialysis => 'Pós-diálise',
        };
    }
}
