<?php

namespace App\Modules\Dialysis\Enums;

enum HemodialysisSessionType: string
{
    case Routine = 'routine';
    case Extra = 'extra';
    case Emergency = 'emergency';
    case Inpatient = 'inpatient';
    case Isolated = 'isolated';

    public function label(): string
    {
        return match ($this) {
            self::Routine => 'Rotina',
            self::Extra => 'Extra',
            self::Emergency => 'Emergência',
            self::Inpatient => 'Internado',
            self::Isolated => 'Isolamento',
        };
    }
}
