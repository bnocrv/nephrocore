<?php

namespace App\Modules\Consumptions\Services;

use App\Models\User;
use App\Modules\Consumptions\Models\PatientConsumptionItem;
use App\Modules\Inventory\Enums\InventoryMovementType;
use App\Modules\Inventory\Models\InventoryItem;
use App\Modules\Inventory\Services\InventoryMovementService;
use Illuminate\Http\Request;

class PatientConsumptionStockService
{
    public function __construct(private readonly InventoryMovementService $movements) {}

    public function consume(PatientConsumptionItem $item, User $actor, ?Request $request = null)
    {
        $consumption = $item->consumption;

        return $this->movements->exit($item->inventoryItem, [
            'unit_id' => $item->unit_id,
            'batch_id' => $item->batch_id,
            'quantity' => (float) $item->quantity,
            'unit_cost' => $item->unit_cost,
            'patient_id' => $consumption->patient_id,
            'hemodialysis_session_id' => $consumption->hemodialysis_session_id,
            'reference_type' => $consumption->getMorphClass(),
            'reference_id' => $consumption->id,
            'reason' => $item->reason ?: 'Consumo por paciente/sessão',
            'occurred_at' => $consumption->occurred_at,
            'performed_by' => $consumption->performed_by ?? $actor->id,
            'metadata' => ['patient_consumption_item_id' => $item->id, 'consumption_type' => $item->consumption_type?->value ?? $item->consumption_type],
        ], $actor, $request, InventoryMovementType::Consumption);
    }

    public function return(PatientConsumptionItem $item, float $quantity, User $actor, ?Request $request = null)
    {
        return $this->movements->entry(InventoryItem::query()->findOrFail($item->inventory_item_id), [
            'unit_id' => $item->unit_id,
            'batch_id' => $item->batch_id,
            'quantity' => $quantity,
            'unit_cost' => $item->unit_cost,
            'patient_id' => $item->consumption->patient_id,
            'hemodialysis_session_id' => $item->consumption->hemodialysis_session_id,
            'reference_type' => $item->consumption->getMorphClass(),
            'reference_id' => $item->consumption->id,
            'reason' => 'Devolução de consumo clínico',
            'metadata' => ['patient_consumption_item_id' => $item->id],
        ], $actor, $request, InventoryMovementType::Return);
    }

    public function waste(PatientConsumptionItem $item, float $quantity, string $reason, User $actor, ?Request $request = null)
    {
        return $this->movements->exit($item->inventoryItem, [
            'unit_id' => $item->unit_id,
            'batch_id' => $item->batch_id,
            'quantity' => $quantity,
            'unit_cost' => $item->unit_cost,
            'patient_id' => $item->consumption->patient_id,
            'hemodialysis_session_id' => $item->consumption->hemodialysis_session_id,
            'reference_type' => $item->consumption->getMorphClass(),
            'reference_id' => $item->consumption->id,
            'reason' => $reason,
            'metadata' => ['patient_consumption_item_id' => $item->id],
        ], $actor, $request, InventoryMovementType::Loss);
    }
}
