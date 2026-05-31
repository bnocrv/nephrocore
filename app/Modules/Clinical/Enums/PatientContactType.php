<?php

namespace App\Modules\Clinical\Enums;

enum PatientContactType: string
{
    case Family = 'family';
    case LegalResponsible = 'legal_responsible';
    case FinancialResponsible = 'financial_responsible';
    case Emergency = 'emergency';
    case Caregiver = 'caregiver';
    case Companion = 'companion';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Family => 'Familiar',
            self::LegalResponsible => 'Responsável legal',
            self::FinancialResponsible => 'Responsável financeiro',
            self::Emergency => 'Emergência',
            self::Caregiver => 'Cuidador',
            self::Companion => 'Acompanhante',
            self::Other => 'Outro',
        };
    }
}
