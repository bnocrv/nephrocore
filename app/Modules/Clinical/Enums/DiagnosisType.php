<?php

namespace App\Modules\Clinical\Enums;

enum DiagnosisType: string
{
    case Main = 'main';
    case Secondary = 'secondary';
    case Hypothesis = 'hypothesis';
    case Differential = 'differential';
    case Historical = 'historical';
    case Complication = 'complication';
    case NephrologyBase = 'nephrology_base';

    public function label(): string
    {
        return match ($this) {
            self::Main => 'Principal',
            self::Secondary => 'Secundário',
            self::Hypothesis => 'Hipótese',
            self::Differential => 'Diferencial',
            self::Historical => 'Histórico',
            self::Complication => 'Complicação',
            self::NephrologyBase => 'Base nefrológica',
        };
    }
}
