<?php

namespace App\Modules\Administration\Enums;

enum ProfessionalCoverageType: string
{
    case Regular = 'regular';
    case OnCall = 'on_call';
    case Backup = 'backup';
    case Overtime = 'overtime';
    case Replacement = 'replacement';
    case Emergency = 'emergency';

    public function label(): string
    {
        return match ($this) {
            self::Regular => 'Regular',self::OnCall => 'Sobreaviso',self::Backup => 'Retaguarda',self::Overtime => 'Hora extra',self::Replacement => 'Substituição',self::Emergency => 'Emergencial'
        };
    }
}
