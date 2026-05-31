<?php

namespace App\Modules\Clinical\Enums;

enum SoapNoteSection: string
{
    case Subjective = 'subjective';
    case Objective = 'objective';
    case Assessment = 'assessment';
    case Plan = 'plan';

    public function label(): string
    {
        return match ($this) {
            self::Subjective => 'Subjetivo',
            self::Objective => 'Objetivo',
            self::Assessment => 'Avaliação',
            self::Plan => 'Plano',
        };
    }
}
