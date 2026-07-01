<?php

namespace App\Modules\Inventory\Enums;

enum InventoryLocationType: string
{
    case Warehouse = 'warehouse';
    case Pharmacy = 'pharmacy';
    case DialysisRoom = 'dialysis_room';
    case NursingStation = 'nursing_station';
    case EmergencyCart = 'emergency_cart';
    case Administrative = 'administrative';
    case Quarantine = 'quarantine';
    case Disposal = 'disposal';

    public function label(): string
    {
        return match ($this) {
            self::Warehouse => 'Almoxarifado', self::Pharmacy => 'Farmácia', self::DialysisRoom => 'Sala de hemodiálise', self::NursingStation => 'Posto de enfermagem', self::EmergencyCart => 'Carrinho de emergência', self::Administrative => 'Administrativo', self::Quarantine => 'Quarentena', self::Disposal => 'Descarte'
        };
    }
}
