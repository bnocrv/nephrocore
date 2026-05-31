<?php

namespace App\Modules\Inventory\Services;

use App\Models\User;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Inventory\Enums\InventoryMovementType;
use App\Modules\Inventory\Enums\InventoryTransferStatus;
use App\Modules\Inventory\Models\InventoryBatch;
use App\Modules\Inventory\Models\InventoryTransferRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InventoryTransferService
{
    public function __construct(private readonly InventoryStockService $stock, private readonly InventoryMovementService $movements, private readonly AuditLogger $audit) {}

    public function request(array $data, User $actor, ?Request $request = null): InventoryTransferRequest
    {
        $batch = InventoryBatch::query()->find($data['batch_id'] ?? null);
        if ($batch && (float) $batch->quantity_available - (float) $batch->quantity_reserved < (float) $data['requested_quantity']) {
            throw ValidationException::withMessages(['requested_quantity' => 'Transferência exige saldo disponível.']);
        }

        $transfer = InventoryTransferRequest::query()->create($data + ['status' => InventoryTransferStatus::Requested->value, 'requested_by' => $actor->id, 'requested_at' => now()]);
        $this->audit->info('inventory.transfer_requested', $transfer, ['item_id' => $transfer->item_id, 'batch_id' => $transfer->batch_id, 'quantity' => $transfer->requested_quantity, 'unit_id' => $transfer->unit_id], $request);

        return $transfer;
    }

    public function approve(InventoryTransferRequest $transfer, User $actor, ?float $quantity = null, ?Request $request = null): InventoryTransferRequest
    {
        $transfer->update(['status' => InventoryTransferStatus::Approved->value, 'approved_quantity' => $quantity ?: $transfer->requested_quantity, 'approved_by' => $actor->id, 'approved_at' => now()]);
        $this->audit->info('inventory.transfer_approved', $transfer, ['item_id' => $transfer->item_id, 'batch_id' => $transfer->batch_id, 'quantity' => $transfer->approved_quantity, 'unit_id' => $transfer->unit_id], $request);

        return $transfer->refresh();
    }

    public function reject(InventoryTransferRequest $transfer, User $actor, ?string $notes = null): InventoryTransferRequest
    {
        $transfer->update(['status' => InventoryTransferStatus::Rejected->value, 'approved_by' => $actor->id, 'approved_at' => now(), 'notes' => $notes ?: $transfer->notes]);

        return $transfer->refresh();
    }

    public function cancel(InventoryTransferRequest $transfer, User $actor): InventoryTransferRequest
    {
        $transfer->update(['status' => InventoryTransferStatus::Cancelled->value, 'completed_by' => $actor->id]);

        return $transfer->refresh();
    }

    public function complete(InventoryTransferRequest $transfer, User $actor, ?Request $request = null): InventoryTransferRequest
    {
        if ($transfer->status !== InventoryTransferStatus::Approved) {
            throw ValidationException::withMessages(['status' => 'Apenas transferências aprovadas podem ser concluídas.']);
        }

        return DB::transaction(function () use ($transfer, $actor, $request): InventoryTransferRequest {
            $batch = InventoryBatch::query()->lockForUpdate()->findOrFail($transfer->batch_id);
            $quantity = (float) ($transfer->approved_quantity ?: $transfer->requested_quantity);
            if ((float) $batch->quantity_available - (float) $batch->quantity_reserved < $quantity) {
                throw ValidationException::withMessages(['requested_quantity' => 'Saldo insuficiente para concluir transferência.']);
            }

            $this->movements->exit($transfer->item, ['batch_id' => $batch->id, 'quantity' => $quantity, 'unit_id' => $transfer->unit_id, 'location_id' => $transfer->from_location_id, 'target_location_id' => $transfer->to_location_id, 'reason' => 'Transferência '.$transfer->id], $actor, $request, InventoryMovementType::Transfer);
            InventoryBatch::query()->create(['unit_id' => $transfer->unit_id, 'item_id' => $transfer->item_id, 'supplier_id' => $batch->supplier_id, 'location_id' => $transfer->to_location_id, 'batch_number' => $batch->batch_number, 'manufacture_date' => $batch->manufacture_date, 'expiration_date' => $batch->expiration_date, 'quantity_available' => $quantity, 'unit_cost' => $batch->unit_cost, 'status' => $batch->status?->value ?? $batch->status, 'created_by' => $actor->id, 'updated_by' => $actor->id]);
            $transfer->update(['status' => InventoryTransferStatus::Completed->value, 'completed_by' => $actor->id, 'completed_at' => now()]);
            $this->audit->info('inventory.transfer_completed', $transfer, ['item_id' => $transfer->item_id, 'batch_id' => $transfer->batch_id, 'quantity' => $quantity, 'unit_id' => $transfer->unit_id], $request);

            return $transfer->refresh();
        });
    }
}
