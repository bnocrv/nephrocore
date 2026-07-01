<?php

namespace App\Modules\NursingSAE\Enums;

enum NursingDiagnosisStatus: string
{
    case Active = 'active';
    case Resolved = 'resolved';
    case Suspended = 'suspended';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Ativo',self::Resolved => 'Resolvido',self::Suspended => 'Suspenso'
        };
    }
}
