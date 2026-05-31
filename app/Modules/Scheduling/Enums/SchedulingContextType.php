<?php

namespace App\Modules\Scheduling\Enums;

enum SchedulingContextType: string
{
    case MedicalAppointment = 'medical_appointment';
    case HemodialysisSchedule = 'hemodialysis_schedule';
    case HemodialysisSession = 'hemodialysis_session';
    case ProfessionalRoster = 'professional_roster';
    case Room = 'room';
    case Station = 'station';
    case Machine = 'machine';
    case Patient = 'patient';
    case Unit = 'unit';

    public function label(): string
    {
        return match ($this) {
            self::MedicalAppointment => 'Consulta médica',
            self::HemodialysisSchedule => 'Agenda operacional HD',
            self::HemodialysisSession => 'Sessão de hemodiálise',
            self::ProfessionalRoster => 'Escala profissional',
            self::Room => 'Sala',
            self::Station => 'Cadeira HD',
            self::Machine => 'Máquina HD',
            self::Patient => 'Paciente',
            self::Unit => 'Unidade',
        };
    }
}
