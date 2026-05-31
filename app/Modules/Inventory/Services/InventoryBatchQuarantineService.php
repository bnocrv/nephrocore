<?php

namespace App\Modules\Inventory\Services;

use App\Models\User;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Core\Services\NotificationService;
use App\Modules\Inventory\Enums\InventoryBatchStatus;
use App\Modules\Inventory\Enums\InventoryBatchTraceEventType;
use App\Modules\Inventory\Models\InventoryBatch;
use Illuminate\Validation\ValidationException;

class InventoryBatchQuarantineService
{
    public function __construct(private readonly InventoryBatchTraceService $trace, private readonly AuditLogger $audit, private readonly NotificationService $notifications) {}

    public function quarantine(InventoryBatch $batch, User $actor, ?string $reason = null): InventoryBatch
    {
        if ($batch->status === InventoryBatchStatus::Depleted) {
            throw ValidationException::withMessages(['batch_id' => 'Lote esgotado não pode entrar em quarentena operacional.']);
        }

        $batch->update(['status' => InventoryBatchStatus::Quarantined->value, 'updated_by' => $actor->id, 'metadata' => array_merge($batch->metadata ?? [], ['quarantine_reason' => $reason])]);
        $this->trace->register($batch, InventoryBatchTraceEventType::Quarantined, ['quantity' => $batch->quantity_available, 'description' => $reason ?: 'Lote colocado em quarentena'], $actor);
        $this->audit->warning('inventory.batch_quarantined', $batch, ['batch_id' => $batch->id, 'item_id' => $batch->item_id, 'unit_id' => $batch->unit_id]);
        $this->notifications->notifyPermission('inventory_recalls.quarantine', ['title' => 'Lote em quarentena', 'message' => $batch->item?->name.' lote '.$batch->batch_number.' bloqueado.', 'category' => 'inventory', 'severity' => 'warning', 'unit_id' => $batch->unit_id, 'metadata' => ['batch_id' => $batch->id]]);

        return $batch->refresh();
    }

    public function release(InventoryBatch $batch, User $actor, ?string $reason = null): InventoryBatch
    {
        $batch->update(['status' => InventoryBatchStatus::Available->value, 'updated_by' => $actor->id]);
        $this->trace->register($batch, InventoryBatchTraceEventType::Released, ['quantity' => $batch->quantity_available, 'description' => $reason ?: 'Lote liberado'], $actor);
        $this->audit->info('inventory.batch_released', $batch, ['batch_id' => $batch->id, 'item_id' => $batch->item_id, 'unit_id' => $batch->unit_id]);

        return $batch->refresh();
    }

    public function dispose(InventoryBatch $batch, User $actor, string $reason): InventoryBatch
    {
        $quantity = (float) $batch->quantity_available;
        $batch->update(['quantity_available' => 0, 'quantity_reserved' => 0, 'status' => InventoryBatchStatus::Depleted->value, 'updated_by' => $actor->id, 'metadata' => array_merge($batch->metadata ?? [], ['disposal_reason' => $reason])]);
        $this->trace->register($batch, InventoryBatchTraceEventType::Disposed, ['quantity' => $quantity, 'description' => $reason], $actor);
        $this->audit->critical('inventory.batch_disposed', $batch, ['batch_id' => $batch->id, 'item_id' => $batch->item_id, 'quantity' => $quantity, 'unit_id' => $batch->unit_id]);
        $this->notifications->notifyPermission('inventory_recalls.dispose', ['title' => 'Descarte de lote realizado', 'message' => $batch->item?->name.' lote '.$batch->batch_number.' descartado.', 'category' => 'inventory', 'severity' => 'warning', 'unit_id' => $batch->unit_id, 'metadata' => ['batch_id' => $batch->id, 'quantity' => $quantity]]);

        return $batch->refresh();
    }
}
