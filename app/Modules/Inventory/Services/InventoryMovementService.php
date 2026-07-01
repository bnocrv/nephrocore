<?php

namespace App\Modules\Inventory\Services;

use App\Models\User;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Inventory\Enums\InventoryBatchStatus;
use App\Modules\Inventory\Enums\InventoryMovementType;
use App\Modules\Inventory\Models\InventoryBatch;
use App\Modules\Inventory\Models\InventoryItem;
use App\Modules\Inventory\Models\InventoryMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InventoryMovementService
{
    public function __construct(
        private readonly InventoryStockService $stock,
        private readonly AuditLogger $audit,
        private readonly InventoryAlertService $alerts,
        private readonly InventoryBatchTraceService $trace,
        private readonly InventoryBatchRecallService $recalls,
        private readonly InventorySafetyBlockService $safetyBlocks,
    ) {}

    public function entry(InventoryItem $item, array $data, User $actor, ?Request $request = null, InventoryMovementType $type = InventoryMovementType::Entry): InventoryMovement
    {
        $this->assertActive($item);

        return DB::transaction(function () use ($item, $data, $actor, $request, $type): InventoryMovement {
            $batch = isset($data['batch_id']) ? InventoryBatch::query()->lockForUpdate()->findOrFail($data['batch_id']) : null;
            if ($batch) {
                if ($batch->status === InventoryBatchStatus::Depleted && filled($batch->metadata['disposal_reason'] ?? null)) {
                    throw ValidationException::withMessages(['batch_id' => 'Lote descartado não pode voltar ao estoque.']);
                }
                $batch->increment('quantity_available', (float) $data['quantity']);
                if (isset($data['unit_cost'])) {
                    $batch->forceFill(['unit_cost' => $data['unit_cost']])->save();
                }
                $this->stock->refreshBatchStatus($batch);
            }

            return $this->createMovement($item, $batch, $data, $type, $actor, $request);
        });
    }

    public function exit(InventoryItem $item, array $data, User $actor, ?Request $request = null, InventoryMovementType $type = InventoryMovementType::Exit): InventoryMovement
    {
        $this->assertActive($item);
        if (in_array($type, [InventoryMovementType::Disposal, InventoryMovementType::Loss], true) && blank($data['reason'] ?? null)) {
            throw ValidationException::withMessages(['reason' => 'Perda ou descarte exige motivo.']);
        }

        return DB::transaction(function () use ($item, $data, $actor, $request, $type): InventoryMovement {
            $batch = isset($data['batch_id']) ? InventoryBatch::query()->lockForUpdate()->findOrFail($data['batch_id']) : null;
            if ($batch) {
                $this->assertConsumableBatch($batch, (bool) ($data['override_expired'] ?? false), $type === InventoryMovementType::Disposal);
                $this->decrementBatch($batch, (float) $data['quantity']);

                return $this->createMovement($item, $batch, $data, $type, $actor, $request);
            }

            $movement = null;
            foreach ($this->stock->fefoBatches($item, (float) $data['quantity'], $data['unit_id'] ?? session('current_unit_id'), $data['location_id'] ?? null, (bool) ($data['override_expired'] ?? false)) as [$fefoBatch, $quantity]) {
                $this->assertConsumableBatch($fefoBatch, (bool) ($data['override_expired'] ?? false), $type === InventoryMovementType::Disposal);
                $this->decrementBatch($fefoBatch, $quantity);
                $movement = $this->createMovement($item, $fefoBatch, $data + ['quantity' => $quantity], $type, $actor, $request);
            }

            return $movement;
        });
    }

    public function adjustment(InventoryItem $item, array $data, User $actor, ?Request $request = null): InventoryMovement
    {
        if (blank($data['reason'] ?? null)) {
            throw ValidationException::withMessages(['reason' => 'Ajuste de inventário exige justificativa.']);
        }

        $type = (float) $data['quantity'] >= 0 ? InventoryMovementType::AdjustmentPositive : InventoryMovementType::AdjustmentNegative;
        $data['quantity'] = abs((float) $data['quantity']);

        return $type === InventoryMovementType::AdjustmentPositive
            ? $this->entry($item, $data, $actor, $request)
            : $this->exit($item, $data, $actor, $request, $type);
    }

    public function reserve(InventoryBatch $batch, float $quantity, User $actor): InventoryMovement
    {
        return DB::transaction(function () use ($batch, $quantity, $actor): InventoryMovement {
            $batch = InventoryBatch::query()->lockForUpdate()->findOrFail($batch->id);
            if ((float) $batch->quantity_available - (float) $batch->quantity_reserved < $quantity) {
                throw ValidationException::withMessages(['quantity' => 'Saldo disponível insuficiente para reserva.']);
            }
            $batch->increment('quantity_reserved', $quantity);
            $this->stock->refreshBatchStatus($batch);

            return $this->createMovement($batch->item, $batch, ['quantity' => $quantity, 'unit_id' => $batch->unit_id, 'location_id' => $batch->location_id, 'reason' => 'Reserva de estoque'], InventoryMovementType::Reservation, $actor);
        });
    }

    public function releaseReservation(InventoryBatch $batch, float $quantity, User $actor): InventoryMovement
    {
        return DB::transaction(function () use ($batch, $quantity, $actor): InventoryMovement {
            $batch = InventoryBatch::query()->lockForUpdate()->findOrFail($batch->id);
            $batch->decrement('quantity_reserved', min($quantity, (float) $batch->quantity_reserved));
            $this->stock->refreshBatchStatus($batch);

            return $this->createMovement($batch->item, $batch, ['quantity' => $quantity, 'unit_id' => $batch->unit_id, 'location_id' => $batch->location_id, 'reason' => 'Liberação de reserva'], InventoryMovementType::ReleaseReservation, $actor);
        });
    }

    private function createMovement(InventoryItem $item, ?InventoryBatch $batch, array $data, InventoryMovementType $type, User $actor, ?Request $request = null): InventoryMovement
    {
        $movement = InventoryMovement::query()->create([
            'unit_id' => $data['unit_id'] ?? $batch?->unit_id ?? $item->unit_id ?? session('current_unit_id'),
            'item_id' => $item->id,
            'batch_id' => $batch?->id,
            'location_id' => $data['location_id'] ?? $batch?->location_id,
            'target_location_id' => $data['target_location_id'] ?? null,
            'movement_type' => $type->value,
            'quantity' => (float) $data['quantity'],
            'unit_cost' => $data['unit_cost'] ?? $batch?->unit_cost,
            'total_cost' => isset($data['unit_cost']) ? (float) $data['unit_cost'] * (float) $data['quantity'] : null,
            'reference_type' => $data['reference_type'] ?? null,
            'reference_id' => $data['reference_id'] ?? null,
            'patient_id' => $data['patient_id'] ?? null,
            'hemodialysis_session_id' => $data['hemodialysis_session_id'] ?? null,
            'reason' => $data['reason'] ?? null,
            'occurred_at' => $data['occurred_at'] ?? now(),
            'performed_by' => $data['performed_by'] ?? $actor->id,
            'metadata' => $data['metadata'] ?? null,
            'created_by' => $actor->id,
        ]);

        $severity = $item->controlled || in_array($type, [InventoryMovementType::Disposal, InventoryMovementType::Loss], true) ? 'critical' : 'info';
        $this->audit->{$severity === 'critical' ? 'critical' : 'info'}('inventory.movement_'.$type->value, $movement, ['item_id' => $item->id, 'batch_id' => $batch?->id, 'location_id' => $movement->location_id, 'movement_id' => $movement->id, 'quantity' => $movement->quantity, 'unit_id' => $movement->unit_id, 'patient_id' => $movement->patient_id, 'session_id' => $movement->hemodialysis_session_id], $request);
        $this->alerts->notifyIfNeeded($item, $movement->unit_id);
        $this->trace->fromMovement($movement->loadMissing(['batch', 'createdBy']));

        return $movement;
    }

    private function decrementBatch(InventoryBatch $batch, float $quantity): void
    {
        if ((float) $batch->quantity_available - (float) $batch->quantity_reserved < $quantity) {
            throw ValidationException::withMessages(['quantity' => 'Saída não pode deixar saldo negativo.']);
        }
        $batch->decrement('quantity_available', $quantity);
        $this->stock->refreshBatchStatus($batch);
    }

    private function assertActive(InventoryItem $item): void
    {
        if (! $item->active) {
            throw ValidationException::withMessages(['item_id' => 'Item inativo não recebe movimentação.']);
        }
    }

    private function assertConsumableBatch(InventoryBatch $batch, bool $overrideExpired, bool $allowDisposal = false): void
    {
        if (! $allowDisposal && $batch->status === InventoryBatchStatus::Quarantined) {
            throw ValidationException::withMessages(['batch_id' => 'Lote em quarentena não pode ser consumido ou transferido.']);
        }
        if (! $allowDisposal && $batch->status === InventoryBatchStatus::Blocked) {
            throw ValidationException::withMessages(['batch_id' => 'Lote bloqueado não pode ser consumido ou transferido.']);
        }
        if (! $allowDisposal && $this->safetyBlocks->activeBlockExists($batch)) {
            throw ValidationException::withMessages(['batch_id' => 'Lote com bloqueio sanitário ativo não pode ser consumido, dispensado ou transferido.']);
        }
        if ($batch->status === InventoryBatchStatus::Depleted) {
            throw ValidationException::withMessages(['batch_id' => 'Lote esgotado ou descartado não pode ser movimentado.']);
        }
        if (! $allowDisposal && $this->recalls->batchHasOpenRecall($batch)) {
            throw ValidationException::withMessages(['batch_id' => 'Lote em recall aberto não pode ser consumido ou transferido.']);
        }
        if ($batch->expiration_date?->isPast() && ! $overrideExpired) {
            throw ValidationException::withMessages(['batch_id' => 'Lote vencido não pode ser consumido sem override autorizado.']);
        }
    }
}
