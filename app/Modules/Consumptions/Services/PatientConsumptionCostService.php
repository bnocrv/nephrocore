<?php

namespace App\Modules\Consumptions\Services;

use App\Modules\Consumptions\Models\PatientConsumption;
use App\Modules\Consumptions\Models\PatientConsumptionItem;

class PatientConsumptionCostService
{
    public function applyItemCost(PatientConsumptionItem $item): PatientConsumptionItem
    {
        $unitCost = $item->batch?->unit_cost ?? $item->inventoryItem?->metadata['last_unit_cost'] ?? null;

        $item->forceFill([
            'unit_cost' => $unitCost,
            'total_cost' => $unitCost !== null ? (float) $unitCost * (float) $item->quantity : null,
        ])->save();

        return $item->refresh();
    }

    public function summary(PatientConsumption $consumption): array
    {
        $items = $consumption->items;

        return [
            'items' => $items->count(),
            'estimated_total' => (float) $items->sum('total_cost'),
            'returned_total' => (float) $items->sum(fn (PatientConsumptionItem $item) => (float) $item->returned_quantity * (float) $item->unit_cost),
            'wasted_total' => (float) $items->sum(fn (PatientConsumptionItem $item) => (float) $item->wasted_quantity * (float) $item->unit_cost),
        ];
    }
}
