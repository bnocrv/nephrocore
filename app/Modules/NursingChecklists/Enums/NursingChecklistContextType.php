<?php

namespace App\Modules\NursingChecklists\Enums;

enum NursingChecklistContextType: string
{
    case Patient = 'patient';
    case HemodialysisSession = 'hemodialysis_session';
    case Machine = 'machine';
    case Station = 'station';
    case Unit = 'unit';

    public function label(): string
    {
        return match ($this) {
            self::Patient => 'Paciente',
            self::HemodialysisSession => 'Sessão de hemodiálise',
            self::Machine => 'Máquina',
            self::Station => 'Cadeira/estação',
            self::Unit => 'Unidade',
        };
    }
}
