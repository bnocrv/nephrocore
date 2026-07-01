<?php

namespace App\Modules\Pharmacy\Services;

use App\Modules\Clinical\Models\MedicalPrescription;
use App\Modules\Inventory\Models\InventoryBatch;
use App\Modules\Inventory\Models\InventoryItem;
use App\Modules\Inventory\Services\InventoryStockService;

class PharmacyClinicalValidationService
{
    public function __construct(private readonly InventoryStockService $stock) {}

    public function validate(MedicalPrescription $prescription): array
    {
        $prescription->loadMissing(['items', 'patient.allergies']);
        $alerts = ['allergy' => [], 'interaction' => [], 'dosage' => [], 'stock' => []];
        $seen = [];
        foreach ($prescription->items as $pItem) {
            $name = mb_strtolower($pItem->medication_name.' '.$pItem->generic_name);
            foreach ($prescription->patient->allergies()->active()->get() as $allergy) {
                if ($allergy->allergen && str_contains($name, mb_strtolower($allergy->allergen))) {
                    $alerts['allergy'][] = $pItem->medication_name.' x '.$allergy->allergen;
                }
            }if (isset($seen[$name])) {
                $alerts['interaction'][] = 'Duplicidade simples: '.$pItem->medication_name;
            }$seen[$name] = true;
            if ((float) ($pItem->dosage ?? 0) <= 0) {
                $alerts['dosage'][] = 'Dose ausente ou inválida: '.$pItem->medication_name;
            }$item = $this->inventoryItemFor($pItem->medication_name, $prescription->unit_id);
            if (! $item || $this->stock->availableBalance($item, $prescription->unit_id) <= 0) {
                $alerts['stock'][] = 'Estoque indisponível: '.$pItem->medication_name;
            }
        }

        return $alerts;
    }

    public function inventoryItemFor(string $medication, int $unitId): ?InventoryItem
    {
        return InventoryItem::query()->where('unit_id', $unitId)->active()->where(fn ($q) => $q->where('name', 'like', "%{$medication}%")->orWhere('code', 'like', "%{$medication}%"))->first();
    }

    public function availableBatches(InventoryItem $item, int $unitId)
    {
        return InventoryBatch::query()->where('unit_id', $unitId)->where('item_id', $item->id)->available()->fefo()->get();
    }
}
