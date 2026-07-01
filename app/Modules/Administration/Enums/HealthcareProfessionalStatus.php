<?php

namespace App\Modules\Administration\Enums;

enum HealthcareProfessionalStatus: string
{
    case Active = 'active';
    case Inactive = 'inactive';
    case Suspended = 'suspended';
    case Terminated = 'terminated';
    case OnLeave = 'on_leave';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Ativo',self::Inactive => 'Inativo',self::Suspended => 'Suspenso',self::Terminated => 'Desligado',self::OnLeave => 'Afastado'
        };
    }
}
