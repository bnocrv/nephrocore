<?php

namespace App\Modules\Administration\Enums;

enum ProfessionalAssignmentType: string
{
    case Employee = 'employee';
    case Contractor = 'contractor';
    case Outsourced = 'outsourced';
    case Temporary = 'temporary';
    case Resident = 'resident';
    case Intern = 'intern';

    public function label(): string
    {
        return match ($this) {
            self::Employee => 'Empregado',self::Contractor => 'Prestador',self::Outsourced => 'Terceirizado',self::Temporary => 'Temporário',self::Resident => 'Residente',self::Intern => 'Estagiário'
        };
    }
}
