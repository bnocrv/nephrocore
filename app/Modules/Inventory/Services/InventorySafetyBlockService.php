<?php

namespace App\Modules\Inventory\Services;

use App\Models\User;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Inventory\Enums\InventoryBatchStatus;
use App\Modules\Inventory\Enums\InventoryBatchTraceEventType;
use App\Modules\Inventory\Enums\InventorySafetyBlockStatus;
use App\Modules\Inventory\Enums\InventorySafetyBlockType;
use App\Modules\Inventory\Models\InventoryBatch;
use App\Modules\Inventory\Models\InventorySafetyBlock;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InventorySafetyBlockService
{
    public function __construct(private readonly InventoryBatchTraceService $trace, private readonly AuditLogger $audit) {}

    public function block(InventoryBatch $batch, InventorySafetyBlockType $type, string $reason, ?User $actor = null, ?Request $request = null, array $metadata = []): InventorySafetyBlock
    {
        return DB::transaction(function () use ($batch, $type, $reason, $actor, $request, $metadata): InventorySafetyBlock {
            $block = InventorySafetyBlock::query()->where('batch_id', $batch->id)->where('block_type', $type->value)->where('status', InventorySafetyBlockStatus::Active->value)->first();
            if (! $block) {
                $block = InventorySafetyBlock::query()->create(['unit_id' => $batch->unit_id, 'batch_id' => $batch->id, 'item_id' => $batch->item_id, 'block_type' => $type->value, 'reason' => $reason, 'status' => InventorySafetyBlockStatus::Active->value, 'blocked_at' => now(), 'blocked_by' => $actor?->id, 'metadata' => $metadata]);
            }

            $batchStatus = $type === InventorySafetyBlockType::Quarantine ? InventoryBatchStatus::Quarantined : InventoryBatchStatus::Blocked;
            $batch->forceFill(['status' => $batchStatus->value, 'updated_by' => $actor?->id ?? $batch->updated_by, 'metadata' => array_merge($batch->metadata ?? [], ['safety_block' => $type->value, 'safety_block_reason' => $reason])])->save();
            $traceType = match ($type) {
                InventorySafetyBlockType::Quarantine => InventoryBatchTraceEventType::Quarantined,
                InventorySafetyBlockType::Recall => InventoryBatchTraceEventType::Recalled,
                default => InventoryBatchTraceEventType::Blocked,
            };
            $this->trace->register($batch, $traceType, ['quantity' => $batch->quantity_available, 'description' => $reason, 'reference_type' => $block->getMorphClass(), 'reference_id' => $block->id, 'metadata' => ['safety_block_type' => $type->value]], $actor);
            $this->audit->warning('inventory.safety_block_created', $block, ['batch_id' => $batch->id, 'item_id' => $batch->item_id, 'unit_id' => $batch->unit_id, 'block_type' => $type->value], $request);

            return $block->refresh();
        });
    }

    public function release(InventoryBatch $batch, User $actor, string $reason, ?Request $request = null): InventoryBatch
    {
        if (blank($reason)) {
            throw ValidationException::withMessages(['reason' => 'Liberação de lote exige justificativa.']);
        }

        return DB::transaction(function () use ($batch, $actor, $reason, $request): InventoryBatch {
            InventorySafetyBlock::query()->where('batch_id', $batch->id)->where('status', InventorySafetyBlockStatus::Active->value)->update(['status' => InventorySafetyBlockStatus::Released->value, 'released_at' => now(), 'released_by' => $actor->id, 'release_reason' => $reason]);
            $status = $batch->expiration_date?->isPast() ? InventoryBatchStatus::Expired : InventoryBatchStatus::Available;
            $batch->forceFill(['status' => $status->value, 'updated_by' => $actor->id])->save();
            $this->trace->register($batch, InventoryBatchTraceEventType::Released, ['quantity' => $batch->quantity_available, 'description' => $reason], $actor);
            $this->audit->critical('inventory.safety_block_released', $batch, ['batch_id' => $batch->id, 'unit_id' => $batch->unit_id, 'reason' => $reason], $request);

            return $batch->refresh();
        });
    }

    public function activeBlockExists(InventoryBatch $batch): bool
    {
        return InventorySafetyBlock::query()->where('batch_id', $batch->id)->where('status', InventorySafetyBlockStatus::Active->value)->exists();
    }
}
