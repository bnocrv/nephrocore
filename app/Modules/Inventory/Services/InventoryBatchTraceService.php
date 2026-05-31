<?php

namespace App\Modules\Inventory\Services;

use App\Models\User;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Inventory\Enums\InventoryBatchTraceEventStatus;
use App\Modules\Inventory\Enums\InventoryBatchTraceEventType;
use App\Modules\Inventory\Enums\InventoryMovementType;
use App\Modules\Inventory\Models\InventoryBatch;
use App\Modules\Inventory\Models\InventoryBatchTraceEvent;
use App\Modules\Inventory\Models\InventoryMovement;

class InventoryBatchTraceService
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function register(InventoryBatch $batch, InventoryBatchTraceEventType $type, array $data = [], ?User $actor = null): InventoryBatchTraceEvent
    {
        $event = InventoryBatchTraceEvent::query()->create([
            'unit_id' => $data['unit_id'] ?? $batch->unit_id,
            'batch_id' => $batch->id,
            'item_id' => $data['item_id'] ?? $batch->item_id,
            'movement_id' => $data['movement_id'] ?? null,
            'patient_id' => $data['patient_id'] ?? null,
            'hemodialysis_session_id' => $data['hemodialysis_session_id'] ?? null,
            'location_id' => $data['location_id'] ?? $batch->location_id,
            'event_type' => $type->value,
            'event_status' => $data['event_status'] ?? InventoryBatchTraceEventStatus::Confirmed->value,
            'quantity' => $data['quantity'] ?? null,
            'occurred_at' => $data['occurred_at'] ?? now(),
            'description' => $data['description'] ?? $type->label(),
            'reference_type' => $data['reference_type'] ?? null,
            'reference_id' => $data['reference_id'] ?? null,
            'metadata' => $data['metadata'] ?? null,
            'created_by' => $actor?->id ?? $data['created_by'] ?? null,
        ]);

        $this->audit->info('inventory.trace_event_registered', $event, ['batch_id' => $batch->id, 'item_id' => $batch->item_id, 'unit_id' => $event->unit_id, 'event_type' => $type->value, 'patient_id' => $event->patient_id, 'session_id' => $event->hemodialysis_session_id]);

        return $event;
    }

    public function fromMovement(InventoryMovement $movement): ?InventoryBatchTraceEvent
    {
        $batch = $movement->batch;
        if (! $batch) {
            return null;
        }

        return $this->register($batch, $this->typeForMovement($movement), [
            'movement_id' => $movement->id,
            'patient_id' => $movement->patient_id,
            'hemodialysis_session_id' => $movement->hemodialysis_session_id,
            'location_id' => $movement->location_id,
            'quantity' => $movement->quantity,
            'occurred_at' => $movement->occurred_at,
            'reference_type' => $movement->reference_type,
            'reference_id' => $movement->reference_id,
            'metadata' => ['movement_type' => $movement->movement_type?->value ?? $movement->movement_type],
        ], $movement->createdBy);
    }

    private function typeForMovement(InventoryMovement $movement): InventoryBatchTraceEventType
    {
        return match ($movement->movement_type) {
            InventoryMovementType::Entry => InventoryBatchTraceEventType::Received,
            InventoryMovementType::Transfer => InventoryBatchTraceEventType::Transferred,
            InventoryMovementType::Reservation => InventoryBatchTraceEventType::Reserved,
            InventoryMovementType::Consumption => InventoryBatchTraceEventType::Consumed,
            InventoryMovementType::Return, InventoryMovementType::ReleaseReservation => InventoryBatchTraceEventType::Returned,
            InventoryMovementType::Disposal => InventoryBatchTraceEventType::Disposed,
            InventoryMovementType::Loss => InventoryBatchTraceEventType::Lost,
            default => InventoryBatchTraceEventType::Adjusted,
        };
    }
}
