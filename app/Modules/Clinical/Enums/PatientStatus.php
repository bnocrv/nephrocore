<?php

namespace App\Modules\Clinical\Enums;

enum PatientStatus: string
{
    case Active = 'active';
    case Inactive = 'inactive';
    case Transferred = 'transferred';
    case Deceased = 'deceased';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Ativo',
            self::Inactive => 'Inativo',
            self::Transferred => 'Transferido',
            self::Deceased => 'Óbito',
        };
    }
}
