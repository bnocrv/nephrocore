<?php

namespace App\Modules\NursingSAE\Enums;

enum NursingEvolutionType: string
{
    case Admission = 'admission';
    case PreSession = 'pre_session';
    case IntraSession = 'intra_session';
    case PostSession = 'post_session';
    case Incident = 'incident';
    case Discharge = 'discharge';
    case Review = 'review';

    public function label(): string
    {
        return match ($this) {
            self::Admission => 'Admissão',self::PreSession => 'Pré sessão',self::IntraSession => 'Intra sessão',self::PostSession => 'Pós sessão',self::Incident => 'Intercorrência',self::Discharge => 'Alta',self::Review => 'Revisão'
        };
    }
}
