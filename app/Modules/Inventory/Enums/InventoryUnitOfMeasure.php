<?php

namespace App\Modules\Inventory\Enums;

enum InventoryUnitOfMeasure: string
{
    case Unit = 'unit';
    case Box = 'box';
    case Package = 'package';
    case Vial = 'vial';
    case Ampoule = 'ampoule';
    case Tablet = 'tablet';
    case Ml = 'ml';
    case Liter = 'liter';
    case Kg = 'kg';
    case Gram = 'gram';
    case Pair = 'pair';
    case Roll = 'roll';

    public function label(): string
    {
        return match ($this) {
            self::Unit => 'Unidade', self::Box => 'Caixa', self::Package => 'Pacote', self::Vial => 'Frasco', self::Ampoule => 'Ampola', self::Tablet => 'Comprimido', self::Ml => 'ml', self::Liter => 'Litro', self::Kg => 'kg', self::Gram => 'Grama', self::Pair => 'Par', self::Roll => 'Rolo'
        };
    }
}
