<?php

namespace App\Modules\Inventory\Services;

use App\Models\User;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Inventory\Enums\InventoryBatchStatus;
use App\Modules\Inventory\Enums\InventoryDisposalReason;
use App\Modules\Inventory\Enums\InventoryMovementType;
use App\Modules\Inventory\Enums\InventorySafetyBlockStatus;
use App\Modules\Inventory\Models\InventoryBatch;
use App\Modules\Inventory\Models\InventoryDisposalRecord;
use App\Modules\Inventory\Models\InventorySafetyBlock;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InventoryDisposalService
{
    public function __construct(private readonly InventoryMovementService $movements, private readonly AuditLogger $audit) {}

    public function dispose(InventoryBatch $batch, float $quantity, InventoryDisposalReason $reason, User $actor, ?Request $request = null, array $data = []): InventoryDisposalRecord
    {
        if ($quantity <= 0) {
            throw ValidationException::withMessages(['quantity' => 'Quantidade de descarte deve ser positiva.']);
        }
        if ($quantity > (float) $batch->quantity_available) {
            throw ValidationException::withMessages(['quantity' => 'Descarte não pode exceder o saldo do lote.']);
        }
        if ($batch->item?->controlled && blank($data['witnessed_by'] ?? null)) {
            throw ValidationException::withMessages(['witnessed_by' => 'Descarte de medicamento controlado exige testemunha.']);
        }

        return DB::transaction(function () use ($batch, $quantity, $reason, $actor, $request, $data): InventoryDisposalRecord {
            $originalStatus = $batch->status;
            if (in_array($batch->status, [InventoryBatchStatus::Blocked, InventoryBatchStatus::Quarantined, InventoryBatchStatus::Expired], true)) {
                $batch->forceFill(['status' => InventoryBatchStatus::Available->value])->save();
            }

            $movement = $this->movements->exit($batch->item, ['unit_id' => $batch->unit_id, 'batch_id' => $batch->id, 'location_id' => $batch->location_id, 'quantity' => $quantity, 'reason' => $data['notes'] ?? $reason->label(), 'override_expired' => true, 'metadata' => ['inventory_disposal_reason' => $reason->value, 'controlled' => (bool) $batch->item?->controlled]], $actor, $request, InventoryMovementType::Disposal);

            $record = InventoryDisposalRecord::query()->create(['unit_id' => $batch->unit_id, 'batch_id' => $batch->id, 'item_id' => $batch->item_id, 'quantity' => $quantity, 'disposal_reason' => $reason->value, 'disposal_method' => $data['disposal_method'] ?? null, 'disposed_at' => $data['disposed_at'] ?? now(), 'disposed_by' => $actor->id, 'witnessed_by' => $data['witnessed_by'] ?? null, 'notes' => $data['notes'] ?? null, 'movement_id' => $movement->id, 'metadata' => $data['metadata'] ?? null]);

            if ((float) $batch->refresh()->quantity_available <= 0) {
                $batch->forceFill(['status' => InventoryBatchStatus::Depleted->value, 'quantity_reserved' => 0, 'metadata' => array_merge($batch->metadata ?? [], ['disposal_reason' => $reason->value])])->save();
                InventorySafetyBlock::query()->where('batch_id', $batch->id)->where('status', InventorySafetyBlockStatus::Active->value)->update(['status' => InventorySafetyBlockStatus::Disposed->value]);
            } elseif ($originalStatus !== InventoryBatchStatus::Available) {
                $batch->forceFill(['status' => $originalStatus->value])->save();
            }

            $this->audit->critical('inventory.disposal_record_created', $record, ['batch_id' => $batch->id, 'item_id' => $batch->item_id, 'quantity' => $quantity, 'movement_id' => $movement->id, 'unit_id' => $batch->unit_id], $request);

            return $record->refresh();
        });
    }
}
