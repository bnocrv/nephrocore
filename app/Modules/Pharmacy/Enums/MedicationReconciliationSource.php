<?php

namespace App\Modules\Pharmacy\Enums;

enum MedicationReconciliationSource: string
{
    case PatientReport = 'patient_report';
    case Prescription = 'prescription';
    case ExternalDocument = 'external_document';
    case DischargeSummary = 'discharge_summary';
    case CaregiverReport = 'caregiver_report';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::PatientReport => 'Relato do paciente',self::Prescription => 'Prescrição',self::ExternalDocument => 'Documento externo',self::DischargeSummary => 'Resumo de alta',self::CaregiverReport => 'Relato do cuidador',self::Other => 'Outro'
        };
    }
}
