<?php

namespace App\Modules\Inventory\Services;

use App\Models\User;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Inventory\Enums\InventoryCountStatus;
use App\Modules\Inventory\Models\InventoryCount;
use App\Modules\Inventory\Models\InventoryItem;
use Illuminate\Http\Request;

class InventoryCountService
{
    public function __construct(private readonly InventoryStockService $stock, private readonly InventoryMovementService $movements, private readonly AuditLogger $audit) {}

    public function create(array $data, User $actor, ?Request $request = null): InventoryCount
    {
        $item = InventoryItem::query()->findOrFail($data['item_id']);
        $expected = $data['expected_quantity'] ?? $this->stock->balance($item, $data['unit_id'] ?? session('current_unit_id'), $data['location_id'] ?? null);
        $count = InventoryCount::query()->create($data + ['expected_quantity' => $expected, 'difference' => (float) $data['counted_quantity'] - (float) $expected, 'status' => InventoryCountStatus::Counted->value, 'counted_by' => $actor->id, 'counted_at' => now()]);
        $this->audit->info('inventory.count_created', $count, ['item_id' => $count->item_id, 'batch_id' => $count->batch_id, 'quantity' => $count->counted_quantity, 'unit_id' => $count->unit_id], $request);

        return $count;
    }

    public function adjust(InventoryCount $count, User $actor, string $reason, ?Request $request = null): InventoryCount
    {
        $movement = $this->movements->adjustment($count->item, ['batch_id' => $count->batch_id, 'location_id' => $count->location_id, 'unit_id' => $count->unit_id, 'quantity' => (float) $count->difference, 'reason' => $reason], $actor, $request);
        $count->update(['status' => InventoryCountStatus::Adjusted->value, 'adjustment_movement_id' => $movement->id, 'notes' => $reason]);
        $this->audit->info('inventory.count_adjusted', $count, ['item_id' => $count->item_id, 'batch_id' => $count->batch_id, 'movement_id' => $movement->id, 'quantity' => $count->difference, 'unit_id' => $count->unit_id], $request);

        return $count->refresh();
    }
}
