<?php

namespace App\Modules\Scheduling\Enums;

enum SchedulingConflictType: string
{
    case ProfessionalUnavailable = 'professional_unavailable';
    case ProfessionalOverlap = 'professional_overlap';
    case PatientOverlap = 'patient_overlap';
    case RoomUnavailable = 'room_unavailable';
    case StationUnavailable = 'station_unavailable';
    case MachineUnavailable = 'machine_unavailable';
    case MachineOverlap = 'machine_overlap';
    case StationOverlap = 'station_overlap';
    case ScheduleBlock = 'schedule_block';
    case MissingPrescription = 'missing_prescription';
    case MissingVascularAccess = 'missing_vascular_access';
    case WorkloadExceeded = 'workload_exceeded';
    case UnitCapacityExceeded = 'unit_capacity_exceeded';
    case InvalidRecurrence = 'invalid_recurrence';
    case OutsideWorkingHours = 'outside_working_hours';

    public function label(): string
    {
        return match ($this) {
            self::ProfessionalUnavailable => 'Profissional indisponível',
            self::ProfessionalOverlap => 'Sobreposição do profissional',
            self::PatientOverlap => 'Sobreposição do paciente',
            self::RoomUnavailable => 'Sala indisponível',
            self::StationUnavailable => 'Cadeira indisponível',
            self::MachineUnavailable => 'Máquina indisponível',
            self::MachineOverlap => 'Sobreposição de máquina',
            self::StationOverlap => 'Sobreposição de cadeira',
            self::ScheduleBlock => 'Bloqueio de agenda',
            self::MissingPrescription => 'Prescrição dialítica ausente',
            self::MissingVascularAccess => 'Acesso vascular ausente',
            self::WorkloadExceeded => 'Carga horária excedida',
            self::UnitCapacityExceeded => 'Capacidade da unidade excedida',
            self::InvalidRecurrence => 'Recorrência inválida',
            self::OutsideWorkingHours => 'Fora do horário de trabalho',
        };
    }
}
