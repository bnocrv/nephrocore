<?php

namespace App\Modules\Administration\Enums;

enum SettingScopeType: string
{
    case Global = 'global';
    case Organization = 'organization';
    case Clinic = 'clinic';
    case Unit = 'unit';

    public function label(): string
    {
        return match ($this) {
            self::Global => 'Global',
            self::Organization => 'Organização',
            self::Clinic => 'Clínica',
            self::Unit => 'Unidade',
        };
    }
}
