<?php

namespace App\Modules\Dialysis\Enums;

enum HemodialysisIncidentType: string
{
    case Hypotension = 'hypotension';
    case Hypertension = 'hypertension';
    case Cramps = 'cramps';
    case Nausea = 'nausea';
    case Vomiting = 'vomiting';
    case Headache = 'headache';
    case Fever = 'fever';
    case Bleeding = 'bleeding';
    case AccessProblem = 'access_problem';
    case MachineAlarm = 'machine_alarm';
    case Clotting = 'clotting';
    case ChestPain = 'chest_pain';
    case Dyspnea = 'dyspnea';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Hypotension => 'Hipotensão', self::Hypertension => 'Hipertensão', self::Cramps => 'Cãibras', self::Nausea => 'Náusea', self::Vomiting => 'Vômito', self::Headache => 'Cefaleia', self::Fever => 'Febre', self::Bleeding => 'Sangramento', self::AccessProblem => 'Problema no acesso', self::MachineAlarm => 'Alarme de máquina', self::Clotting => 'Coagulação do circuito', self::ChestPain => 'Dor torácica', self::Dyspnea => 'Dispneia', self::Other => 'Outra',
        };
    }
}
