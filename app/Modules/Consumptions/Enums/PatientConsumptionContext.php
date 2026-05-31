<?php

namespace App\Modules\Consumptions\Enums;

enum PatientConsumptionContext: string
{
    case HemodialysisSession = 'hemodialysis_session';
    case MedicationAdministration = 'medication_administration';
    case MedicalProcedure = 'medical_procedure';
    case Dressing = 'dressing';
    case Emergency = 'emergency';
    case Hospitalization = 'hospitalization';
    case Consultation = 'consultation';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::HemodialysisSession => 'Sessão de hemodiálise',
            self::MedicationAdministration => 'Administração medicamentosa',
            self::MedicalProcedure => 'Procedimento médico',
            self::Dressing => 'Curativo',
            self::Emergency => 'Emergência',
            self::Hospitalization => 'Internação',
            self::Consultation => 'Consulta',
            self::Other => 'Outro',
        };
    }
}
