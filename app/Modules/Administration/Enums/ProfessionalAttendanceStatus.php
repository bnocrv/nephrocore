<?php

namespace App\Modules\Administration\Enums;

enum ProfessionalAttendanceStatus: string
{
    case Expected = 'expected';
    case Present = 'present';
    case Late = 'late';
    case Absent = 'absent';
    case Completed = 'completed';
    case JustifiedAbsence = 'justified_absence';

    public function label(): string
    {
        return match ($this) {
            self::Expected => 'Aguardada',self::Present => 'Presente',self::Late => 'Atrasado',self::Absent => 'Ausente',self::Completed => 'Concluída',self::JustifiedAbsence => 'Falta justificada'
        };
    }
}
