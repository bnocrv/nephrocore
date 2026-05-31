<?php

namespace App\Modules\Clinical\Enums;

enum PatientDocumentType: string
{
    case Identity = 'identity';
    case Consent = 'consent';
    case Exam = 'exam';
    case Prescription = 'prescription';
    case Report = 'report';
    case Insurance = 'insurance';
    case Administrative = 'administrative';
    case Clinical = 'clinical';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Identity => 'Identificação',
            self::Consent => 'Consentimento',
            self::Exam => 'Exame',
            self::Prescription => 'Prescrição',
            self::Report => 'Laudo',
            self::Insurance => 'Convênio',
            self::Administrative => 'Administrativo',
            self::Clinical => 'Clínico',
            self::Other => 'Outros',
        };
    }
}
