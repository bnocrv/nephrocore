<?php

namespace App\Modules\Purchases\Enums;

enum PurchaseType: string
{
    case StockReplenishment = 'stock_replenishment';
    case Medication = 'medication';
    case DialysisSupply = 'dialysis_supply';
    case EquipmentPart = 'equipment_part';
    case EmergencyPurchase = 'emergency_purchase';
    case Contract = 'contract';

    public function label(): string
    {
        return match ($this) {
            self::StockReplenishment => 'Reposição de estoque',
            self::Medication => 'Medicamento',
            self::DialysisSupply => 'Insumo de diálise',
            self::EquipmentPart => 'Peça de equipamento',
            self::EmergencyPurchase => 'Compra emergencial',
            self::Contract => 'Contrato',
        };
    }
}
