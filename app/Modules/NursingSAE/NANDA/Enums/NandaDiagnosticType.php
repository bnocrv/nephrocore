<?php

namespace App\Modules\NursingSAE\NANDA\Enums;

enum NandaDiagnosticType: string
{
    case ProblemFocused = 'problem_focused';
    case Risk = 'risk';
    case HealthPromotion = 'health_promotion';
    case Syndrome = 'syndrome';

    public function label(): string
    {
        return match ($this) {
            self::ProblemFocused => 'Foco no problema',self::Risk => 'Risco',self::HealthPromotion => 'Promoção da saúde',self::Syndrome => 'Síndrome'
        };
    }
}
