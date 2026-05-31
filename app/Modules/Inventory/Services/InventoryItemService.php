<?php

namespace App\Modules\Inventory\Services;

use App\Models\User;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Inventory\Models\InventoryItem;
use Illuminate\Http\Request;

class InventoryItemService
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function create(array $data, User $actor, ?Request $request = null): InventoryItem
    {
        $item = InventoryItem::query()->create($data + ['created_by' => $actor->id, 'updated_by' => $actor->id]);
        $this->audit->info('inventory.item_created', $item, ['item_id' => $item->id, 'unit_id' => $item->unit_id], $request);

        return $item;
    }

    public function update(InventoryItem $item, array $data, User $actor, ?Request $request = null): InventoryItem
    {
        $item->update($data + ['updated_by' => $actor->id]);
        $this->audit->info('inventory.item_updated', $item, ['item_id' => $item->id, 'unit_id' => $item->unit_id], $request);

        return $item->refresh();
    }
}
