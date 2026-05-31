<?php

namespace Database\Seeders;

use App\Modules\Administration\Models\Unit;
use App\Modules\Inventory\Enums\InventoryBatchStatus;
use App\Modules\Inventory\Enums\InventoryItemType;
use App\Modules\Inventory\Enums\InventoryLocationType;
use App\Modules\Inventory\Enums\InventoryUnitOfMeasure;
use App\Modules\Inventory\Models\InventoryBatch;
use App\Modules\Inventory\Models\InventoryCategory;
use App\Modules\Inventory\Models\InventoryItem;
use App\Modules\Inventory\Models\InventoryLocation;
use App\Modules\Inventory\Models\InventorySupplier;
use Illuminate\Database\Seeder;

class InventorySeeder extends Seeder
{
    public function run(): void
    {
        $unit = Unit::query()->first();
        if (! $unit) {
            return;
        }

        $categories = collect([
            ['name' => 'Hemodiálise', 'code' => 'HD'],
            ['name' => 'Medicamentos', 'code' => 'MED'],
            ['name' => 'Materiais hospitalares', 'code' => 'MAT'],
            ['name' => 'Higiene e proteção', 'code' => 'HIG'],
        ])->map(fn (array $data) => InventoryCategory::query()->updateOrCreate(['unit_id' => $unit->id, 'code' => $data['code']], $data + ['unit_id' => $unit->id, 'active' => true]));

        $supplier = InventorySupplier::query()->updateOrCreate(['document' => '00.000.000/0001-48'], ['legal_name' => 'Fornecedor Hospitalar NephroCore', 'trade_name' => 'NephroSupply', 'email' => 'suprimentos@nephrocore.local', 'active' => true]);

        $warehouse = InventoryLocation::query()->updateOrCreate(['unit_id' => $unit->id, 'code' => 'ALMOX'], ['name' => 'Almoxarifado central', 'location_type' => InventoryLocationType::Warehouse->value, 'active' => true]);
        $pharmacy = InventoryLocation::query()->updateOrCreate(['unit_id' => $unit->id, 'code' => 'FARM'], ['name' => 'Farmácia', 'location_type' => InventoryLocationType::Pharmacy->value, 'active' => true]);
        $dialysis = InventoryLocation::query()->updateOrCreate(['unit_id' => $unit->id, 'code' => 'SALA-HD'], ['name' => 'Sala de hemodiálise', 'location_type' => InventoryLocationType::DialysisRoom->value, 'active' => true]);

        $items = [
            ['Dialisador', 'DIAL', InventoryItemType::DialysisSupply, InventoryUnitOfMeasure::Unit, 12, true, false, true, $dialysis->id, 28, 90],
            ['Linha arterial', 'LIN-ART', InventoryItemType::DialysisSupply, InventoryUnitOfMeasure::Unit, 20, true, false, true, $dialysis->id, 45, 120],
            ['Linha venosa', 'LIN-VEN', InventoryItemType::DialysisSupply, InventoryUnitOfMeasure::Unit, 20, true, false, true, $dialysis->id, 45, 120],
            ['Agulha AVF', 'AG-AVF', InventoryItemType::DialysisSupply, InventoryUnitOfMeasure::Unit, 40, true, false, true, $dialysis->id, 70, 160],
            ['Soro fisiológico 0,9%', 'SF-500', InventoryItemType::Medication, InventoryUnitOfMeasure::Unit, 30, false, true, false, $pharmacy->id, 64, 80],
            ['Heparina', 'HEP', InventoryItemType::Medication, InventoryUnitOfMeasure::Ampoule, 20, false, true, true, $pharmacy->id, 38, 75],
            ['Luvas', 'LUVA', InventoryItemType::MedicalMaterial, InventoryUnitOfMeasure::Box, 10, false, false, false, $warehouse->id, 30, 180],
            ['Máscara', 'MASC', InventoryItemType::MedicalMaterial, InventoryUnitOfMeasure::Box, 8, false, false, false, $warehouse->id, 22, 160],
            ['Equipo', 'EQUIPO', InventoryItemType::MedicalMaterial, InventoryUnitOfMeasure::Unit, 15, false, false, false, $warehouse->id, 44, 120],
            ['Gaze', 'GAZE', InventoryItemType::MedicalMaterial, InventoryUnitOfMeasure::Package, 12, false, false, false, $warehouse->id, 34, 110],
            ['Clorexidina', 'CLOREX', InventoryItemType::MedicalMaterial, InventoryUnitOfMeasure::Vial, 8, false, false, false, $warehouse->id, 18, 60],
        ];

        foreach ($items as [$name, $code, $type, $unitMeasure, $min, $dialysisSupply, $medication, $controlled, $locationId, $qty, $days]) {
            $category = $categories->firstWhere('code', $dialysisSupply ? 'HD' : ($medication ? 'MED' : 'MAT'));
            $item = InventoryItem::query()->updateOrCreate(['unit_id' => $unit->id, 'code' => $code], ['category_id' => $category?->id, 'name' => $name, 'item_type' => $type->value, 'unit_of_measure' => $unitMeasure->value, 'controlled' => $controlled, 'medication' => $medication, 'dialysis_supply' => $dialysisSupply, 'requires_batch' => true, 'requires_expiration' => true, 'minimum_stock' => $min, 'maximum_stock' => $min * 5, 'reorder_point' => $min * 1.5, 'active' => true]);
            InventoryBatch::query()->updateOrCreate(['unit_id' => $unit->id, 'item_id' => $item->id, 'batch_number' => 'INV-'.str_pad((string) $item->id, 4, '0', STR_PAD_LEFT), 'location_id' => $locationId], ['supplier_id' => $supplier->id, 'expiration_date' => today()->addDays($days), 'quantity_available' => $qty, 'unit_cost' => $medication ? 8.50 : 3.25, 'status' => InventoryBatchStatus::Available->value]);
        }
    }
}
