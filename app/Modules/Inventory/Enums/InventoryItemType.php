<?php

namespace App\Modules\Inventory\Enums;

enum InventoryItemType: string
{
    case Medication = 'medication';
    case MedicalMaterial = 'medical_material';
    case DialysisSupply = 'dialysis_supply';
    case CleaningSupply = 'cleaning_supply';
    case OfficeSupply = 'office_supply';
    case EquipmentPart = 'equipment_part';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Medication => 'Medicamento',
            self::MedicalMaterial => 'Material hospitalar',
            self::DialysisSupply => 'Insumo de hemodiálise',
            self::CleaningSupply => 'Limpeza',
            self::OfficeSupply => 'Administrativo',
            self::EquipmentPart => 'Peça de equipamento',
            self::Other => 'Outro',
        };
    }
}
