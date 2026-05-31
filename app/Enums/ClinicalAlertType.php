<?php

namespace App\Enums;

enum ClinicalAlertType: string
{
    case Allergy = 'allergy';
    case CriticalExam = 'critical_exam';
    case MissedSession = 'missed_session';
    case Infection = 'infection';
    case Medication = 'medication';

    public function label(): string
    {
        return match ($this) {
            self::Allergy => 'Alergia',
            self::CriticalExam => 'Exame crítico',
            self::MissedSession => 'Falta em sessão',
            self::Infection => 'Infecção',
            self::Medication => 'Medicação',
        };
    }

    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $type): array => [$type->value => $type->label()])->all();
    }
}
