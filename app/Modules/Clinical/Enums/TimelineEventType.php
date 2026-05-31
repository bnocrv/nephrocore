<?php

namespace App\Modules\Clinical\Enums;

enum TimelineEventType: string
{
    case ClinicalNote = 'clinical_note';
    case Administrative = 'administrative';
    case Document = 'document';
    case Insurance = 'insurance';
    case Admission = 'admission';
    case Discharge = 'discharge';
    case Transfer = 'transfer';
    case Alert = 'alert';
    case Occurrence = 'occurrence';
    case Observation = 'observation';
    case DialysisPreparation = 'dialysis_preparation';
    case PrescriptionPreparation = 'prescription_preparation';
    case ExamPreparation = 'exam_preparation';

    public function label(): string
    {
        return match ($this) {
            self::ClinicalNote => 'Nota clínica',
            self::Administrative => 'Administrativo',
            self::Document => 'Documento',
            self::Insurance => 'Convênio',
            self::Admission => 'Admissão',
            self::Discharge => 'Alta',
            self::Transfer => 'Transferência',
            self::Alert => 'Alerta',
            self::Occurrence => 'Ocorrência',
            self::Observation => 'Observação',
            self::DialysisPreparation => 'Preparação HD',
            self::PrescriptionPreparation => 'Preparação prescrição',
            self::ExamPreparation => 'Preparação exame',
        };
    }
}
