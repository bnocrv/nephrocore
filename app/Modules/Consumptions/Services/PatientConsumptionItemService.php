<?php

namespace App\Modules\Consumptions\Services;

use App\Models\User;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Consumptions\Enums\PatientConsumptionItemStatus;
use App\Modules\Consumptions\Enums\PatientConsumptionItemType;
use App\Modules\Consumptions\Enums\PatientConsumptionStatus;
use App\Modules\Consumptions\Enums\PatientConsumptionType;
use App\Modules\Consumptions\Models\PatientConsumption;
use App\Modules\Consumptions\Models\PatientConsumptionItem;
use App\Modules\Inventory\Models\InventoryItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PatientConsumptionItemService
{
    public function __construct(
        private readonly PatientConsumptionValidationService $validation,
        private readonly PatientConsumptionStockService $stock,
        private readonly PatientConsumptionCostService $costs,
        private readonly PatientConsumptionTimelineService $timeline,
        private readonly AuditLogger $audit,
    ) {}

    public function create(PatientConsumption $consumption, array $data, User $actor, ?Request $request = null): PatientConsumptionItem
    {
        $inventoryItem = InventoryItem::query()->findOrFail($data['inventory_item_id']);
        $quantity = (float) $data['quantity'];
        $this->validation->assertItemHasStock($inventoryItem, $quantity, $consumption->unit_id, $data['batch_id'] ?? null);

        $item = PatientConsumptionItem::query()->create([
            'unit_id' => $consumption->unit_id,
            'patient_consumption_id' => $consumption->id,
            'inventory_item_id' => $inventoryItem->id,
            'batch_id' => $data['batch_id'] ?? null,
            'prescription_item_id' => $data['prescription_item_id'] ?? null,
            'quantity' => $quantity,
            'unit_of_measure' => $data['unit_of_measure'] ?? ($inventoryItem->unit_of_measure?->value ?? $inventoryItem->unit_of_measure),
            'item_type' => $data['item_type'] ?? $this->itemTypeFor($inventoryItem)->value,
            'consumption_type' => $data['consumption_type'] ?? PatientConsumptionType::Manual->value,
            'status' => PatientConsumptionItemStatus::Pending->value,
            'reason' => $data['reason'] ?? null,
            'metadata' => $data['metadata'] ?? null,
            'created_by' => $actor->id,
            'updated_by' => $actor->id,
        ]);

        $this->costs->applyItemCost($item->load(['batch', 'inventoryItem']));
        $this->audit->info('patient_consumptions.item_added', $item, $this->metadata($item), $request);

        return $item->refresh();
    }

    public function consume(PatientConsumptionItem $item, User $actor, ?Request $request = null): PatientConsumptionItem
    {
        if ($item->status === PatientConsumptionItemStatus::Consumed && $item->movement_id) {
            return $item;
        }

        $this->validation->assertItemHasStock($item->inventoryItem, (float) $item->quantity, $item->unit_id, $item->batch_id);
        $movement = $this->stock->consume($item, $actor, $request);

        $item->forceFill([
            'batch_id' => $item->batch_id ?: $movement?->batch_id,
            'movement_id' => $movement?->id,
            'unit_cost' => $item->unit_cost ?? $movement?->unit_cost,
            'total_cost' => $item->total_cost ?? $movement?->total_cost,
            'status' => PatientConsumptionItemStatus::Consumed->value,
            'updated_by' => $actor->id,
        ])->save();

        $this->audit->info('patient_consumptions.item_consumed', $item, $this->metadata($item), $request);

        return $item->refresh();
    }

    public function return(PatientConsumptionItem $item, float $quantity, User $actor, ?Request $request = null): PatientConsumptionItem
    {
        $this->validation->assertCanReturn($item, $quantity);

        return DB::transaction(function () use ($item, $quantity, $actor, $request): PatientConsumptionItem {
            $movement = $this->stock->return($item, $quantity, $actor, $request);
            $returnedQuantity = (float) $item->returned_quantity + $quantity;
            $item->forceFill(['returned_quantity' => $returnedQuantity])->save();
            $item->forceFill([
                'return_movement_id' => $movement?->id,
                'status' => $returnedQuantity >= (float) $item->quantity ? PatientConsumptionItemStatus::Returned->value : PatientConsumptionItemStatus::Consumed->value,
                'updated_by' => $actor->id,
            ])->save();
            $this->refreshConsumptionReturnStatus($item->consumption);
            $this->audit->info('patient_consumptions.item_returned', $item, $this->metadata($item) + ['quantity' => $quantity], $request);
            $this->timeline->item($item, 'return', $actor, $request);

            return $item->refresh();
        });
    }

    public function waste(PatientConsumptionItem $item, float $quantity, string $reason, User $actor, ?Request $request = null): PatientConsumptionItem
    {
        $this->validation->assertCanWaste($item, $quantity, $reason);

        return DB::transaction(function () use ($item, $quantity, $reason, $actor, $request): PatientConsumptionItem {
            $movement = $this->stock->waste($item, $quantity, $reason, $actor, $request);
            $item->increment('wasted_quantity', $quantity);
            $item->forceFill([
                'waste_movement_id' => $movement?->id,
                'reason' => $reason,
                'status' => PatientConsumptionItemStatus::Wasted->value,
                'updated_by' => $actor->id,
            ])->save();
            $this->audit->warning('patient_consumptions.item_wasted', $item, $this->metadata($item) + ['quantity' => $quantity, 'reason' => $reason], $request);
            $this->timeline->item($item, 'waste', $actor, $request);

            return $item->refresh();
        });
    }

    private function itemTypeFor(InventoryItem $item): PatientConsumptionItemType
    {
        return match (true) {
            (bool) $item->medication => PatientConsumptionItemType::Medication,
            (bool) $item->dialysis_supply => PatientConsumptionItemType::DialysisSupply,
            default => PatientConsumptionItemType::MedicalMaterial,
        };
    }

    private function refreshConsumptionReturnStatus(PatientConsumption $consumption): void
    {
        $items = $consumption->items()->get();
        $allReturned = $items->every(fn (PatientConsumptionItem $item) => (float) $item->returned_quantity >= (float) $item->quantity);
        $anyReturned = $items->contains(fn (PatientConsumptionItem $item) => (float) $item->returned_quantity > 0);
        if ($allReturned || $anyReturned) {
            $consumption->forceFill(['status' => $allReturned ? PatientConsumptionStatus::Returned->value : PatientConsumptionStatus::PartiallyReturned->value])->save();
        }
    }

    private function metadata(PatientConsumptionItem $item): array
    {
        return ['patient_id' => $item->consumption?->patient_id, 'session_id' => $item->consumption?->hemodialysis_session_id, 'inventory_item_id' => $item->inventory_item_id, 'batch_id' => $item->batch_id, 'quantity' => $item->quantity, 'unit_id' => $item->unit_id];
    }
}
