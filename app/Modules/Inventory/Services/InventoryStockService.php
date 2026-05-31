<?php

namespace App\Modules\Inventory\Services;

use App\Modules\Inventory\Enums\InventoryBatchStatus;
use App\Modules\Inventory\Models\InventoryBatch;
use App\Modules\Inventory\Models\InventoryItem;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class InventoryStockService
{
    public function balance(InventoryItem $item, ?int $unitId = null, ?int $locationId = null): float
    {
        return (float) $this->batchQuery($item, $unitId, $locationId)->sum('quantity_available');
    }

    public function availableBalance(InventoryItem $item, ?int $unitId = null, ?int $locationId = null): float
    {
        return (float) $this->batchQuery($item, $unitId, $locationId)->selectRaw('sum(quantity_available - quantity_reserved) as available')->value('available');
    }

    public function fefoBatches(InventoryItem $item, float $quantity, ?int $unitId = null, ?int $locationId = null, bool $allowExpired = false): Collection
    {
        $remaining = $quantity;
        $selected = collect();
        $query = $this->batchQuery($item, $unitId, $locationId)->available()->fefo();
        if (! $allowExpired) {
            $query->where(fn ($query) => $query->whereNull('expiration_date')->orWhere('expiration_date', '>=', today()));
        }

        foreach ($query->get() as $batch) {
            $available = (float) $batch->quantity_available - (float) $batch->quantity_reserved;
            if ($available <= 0) {
                continue;
            }

            $take = min($available, $remaining);
            $selected->push([$batch, $take]);
            $remaining -= $take;
            if ($remaining <= 0.0001) {
                return $selected;
            }
        }

        throw ValidationException::withMessages(['quantity' => 'Saldo insuficiente para a movimentação solicitada.']);
    }

    public function refreshBatchStatus(InventoryBatch $batch): InventoryBatch
    {
        $status = match (true) {
            $batch->expiration_date?->isPast() => InventoryBatchStatus::Expired,
            (float) $batch->quantity_available <= 0 => InventoryBatchStatus::Depleted,
            (float) $batch->quantity_reserved > 0 => InventoryBatchStatus::Reserved,
            default => InventoryBatchStatus::Available,
        };

        $batch->forceFill(['status' => $status->value])->save();

        return $batch->refresh();
    }

    private function batchQuery(InventoryItem $item, ?int $unitId = null, ?int $locationId = null)
    {
        return InventoryBatch::query()
            ->where('item_id', $item->id)
            ->when($unitId, fn ($query) => $query->where('unit_id', $unitId))
            ->when($locationId, fn ($query) => $query->where('location_id', $locationId));
    }
}
