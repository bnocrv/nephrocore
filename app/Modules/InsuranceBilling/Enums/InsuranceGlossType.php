<?php

namespace App\Modules\InsuranceBilling\Enums;

enum InsuranceGlossType: string
{
    case Administrative = 'administrative';
    case Authorization = 'authorization';
    case Eligibility = 'eligibility';
    case Procedure = 'procedure';
    case Documentation = 'documentation';
    case Value = 'value';
    case Duplicate = 'duplicate';
    case Deadline = 'deadline';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Administrative => 'Administrativa', self::Authorization => 'Autorizacao', self::Eligibility => 'Elegibilidade', self::Procedure => 'Procedimento', self::Documentation => 'Documentacao', self::Value => 'Valor', self::Duplicate => 'Duplicidade', self::Deadline => 'Prazo', self::Other => 'Outro',
        };
    }
}
