<?php

namespace App\Modules\Pharmacy\Services;

use App\Models\User;
use App\Modules\Inventory\Enums\InventoryMovementType;
use App\Modules\Inventory\Models\InventoryBatch;
use App\Modules\Inventory\Models\InventoryBatchTraceEvent;
use App\Modules\Inventory\Services\InventoryMovementService;
use App\Modules\Pharmacy\Models\PharmacyDispensationItem;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class PharmacyStockIntegrationService
{
    public function __construct(private readonly InventoryMovementService $movements) {}

    public function dispense(PharmacyDispensationItem $item, User $actor, ?Request $request = null): void
    {
        $item->loadMissing(['dispensation', 'inventoryItem', 'batch']);
        $batch = $item->batch ?: $this->firstBatch($item);
        $movement = $this->movements->exit($item->inventoryItem, ['unit_id' => $item->unit_id, 'batch_id' => $batch->id, 'quantity' => (float) $item->quantity, 'reference_type' => $item::class, 'reference_id' => $item->id, 'patient_id' => $item->dispensation->patient_id, 'hemodialysis_session_id' => $item->dispensation->hemodialysis_session_id, 'reason' => 'Dispensação farmacêutica '.$item->dispensation->dispensation_number, 'metadata' => $this->meta($item, $batch)], $actor, $request, InventoryMovementType::Consumption);
        $item->forceFill(['batch_id' => $batch->id])->save();
        $this->traceMeta($movement->id, $this->meta($item, $batch) + ['movement_type' => 'consumption']);
    }

    public function return(PharmacyDispensationItem $item, float $quantity, User $actor, ?Request $request = null): void
    {
        if ($quantity <= 0) {
            throw ValidationException::withMessages(['quantity' => 'Quantidade de devolução deve ser positiva.']);
        }$item->loadMissing(['dispensation', 'inventoryItem', 'batch']);
        $this->movements->entry($item->inventoryItem, ['unit_id' => $item->unit_id, 'batch_id' => $item->batch_id, 'quantity' => $quantity, 'reference_type' => $item::class, 'reference_id' => $item->id, 'patient_id' => $item->dispensation->patient_id, 'hemodialysis_session_id' => $item->dispensation->hemodialysis_session_id, 'reason' => 'Devolução farmacêutica', 'metadata' => $this->meta($item, $item->batch) + ['pharmacy_return' => true]], $actor, $request);
    }

    public function waste(PharmacyDispensationItem $item, float $quantity, string $reason, User $actor, ?Request $request = null): void
    {
        if (blank($reason)) {
            throw ValidationException::withMessages(['reason' => 'Perda/descarte exige justificativa.']);
        }$item->loadMissing(['dispensation', 'inventoryItem', 'batch']);
        $this->movements->exit($item->inventoryItem, ['unit_id' => $item->unit_id, 'batch_id' => $item->batch_id, 'quantity' => $quantity, 'reference_type' => $item::class, 'reference_id' => $item->id, 'patient_id' => $item->dispensation->patient_id, 'hemodialysis_session_id' => $item->dispensation->hemodialysis_session_id, 'reason' => $reason, 'metadata' => $this->meta($item, $item->batch) + ['pharmacy_waste' => true]], $actor, $request, InventoryMovementType::Disposal);
    }

    private function firstBatch(PharmacyDispensationItem $item): InventoryBatch
    {
        return InventoryBatch::query()->where('unit_id', $item->unit_id)->where('item_id', $item->inventory_item_id)->available()->fefo()->first() ?? throw ValidationException::withMessages(['batch_id' => 'Sem lote disponível para dispensação.']);
    }

    private function traceMeta(int $movementId, array $meta): void
    {
        $event = InventoryBatchTraceEvent::query()->where('movement_id', $movementId)->latest('id')->first();
        if ($event) {
            $event->forceFill(['metadata' => array_merge($event->metadata ?? [], $meta)])->save();
        }
    }

    private function meta(PharmacyDispensationItem $item, ?InventoryBatch $batch): array
    {
        return ['patient_id' => $item->dispensation->patient_id, 'session_id' => $item->dispensation->hemodialysis_session_id, 'dispensation_id' => $item->dispensation_id, 'dispensation_item_id' => $item->id, 'inventory_item_id' => $item->inventory_item_id, 'batch_id' => $batch?->id, 'quantity' => (float) $item->quantity, 'unit_id' => $item->unit_id];
    }
}
