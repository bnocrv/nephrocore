<?php

namespace App\Modules\Administration\Enums;

enum UnitType: string
{
    case Headquarters = 'headquarters';
    case Branch = 'branch';
    case DialysisCenter = 'dialysis_center';
    case Administrative = 'administrative';
    case LaboratorySupport = 'laboratory_support';
    case Warehouse = 'warehouse';

    public function label(): string
    {
        return match ($this) {
            self::Headquarters => 'Matriz',
            self::Branch => 'Filial',
            self::DialysisCenter => 'Centro de Diálise',
            self::Administrative => 'Administrativo',
            self::LaboratorySupport => 'Apoio Laboratorial',
            self::Warehouse => 'Almoxarifado',
        };
    }
}
