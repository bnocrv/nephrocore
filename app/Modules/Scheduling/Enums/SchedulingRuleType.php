<?php

namespace App\Modules\Scheduling\Enums;

enum SchedulingRuleType: string
{
    case Availability = 'availability';
    case Conflict = 'conflict';
    case Capacity = 'capacity';
    case Recurrence = 'recurrence';
    case ProfessionalWorkload = 'professional_workload';
    case DialysisResource = 'dialysis_resource';
    case PatientSafety = 'patient_safety';
    case OperationalBlock = 'operational_block';
    case Priority = 'priority';
    case Custom = 'custom';

    public function label(): string
    {
        return match ($this) {
            self::Availability => 'Disponibilidade',
            self::Conflict => 'Conflito',
            self::Capacity => 'Capacidade',
            self::Recurrence => 'Recorrência',
            self::ProfessionalWorkload => 'Carga horária profissional',
            self::DialysisResource => 'Recurso de hemodiálise',
            self::PatientSafety => 'Segurança do paciente',
            self::OperationalBlock => 'Bloqueio operacional',
            self::Priority => 'Prioridade',
            self::Custom => 'Personalizada',
        };
    }
}
