<?php

namespace App\Modules\Inventory\Services;

use App\Models\User;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Inventory\Enums\InventoryBatchStatus;
use App\Modules\Inventory\Models\InventoryBatch;
use Illuminate\Http\Request;

class InventoryBatchService
{
    public function __construct(private readonly AuditLogger $audit, private readonly InventoryStockService $stock) {}

    public function create(array $data, User $actor, ?Request $request = null): InventoryBatch
    {
        $batch = InventoryBatch::query()->create($data + ['status' => $data['status'] ?? InventoryBatchStatus::Available->value, 'created_by' => $actor->id, 'updated_by' => $actor->id]);
        $this->stock->refreshBatchStatus($batch);
        $this->audit->info('inventory.batch_created', $batch, ['item_id' => $batch->item_id, 'batch_id' => $batch->id, 'unit_id' => $batch->unit_id, 'quantity' => $batch->quantity_available], $request);

        return $batch->refresh();
    }
}
