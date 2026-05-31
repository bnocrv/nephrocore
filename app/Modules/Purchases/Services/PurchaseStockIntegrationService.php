<?php

namespace App\Modules\Purchases\Services;

use App\Models\User;
use App\Modules\Inventory\Enums\InventoryBatchStatus;
use App\Modules\Inventory\Enums\InventoryLocationType;
use App\Modules\Inventory\Models\InventoryBatch;
use App\Modules\Inventory\Models\InventoryBatchTraceEvent;
use App\Modules\Inventory\Models\InventoryLocation;
use App\Modules\Inventory\Services\InventoryMovementService;
use App\Modules\Purchases\Models\PurchaseOrderReceiptItem;
use Illuminate\Http\Request;

class PurchaseStockIntegrationService
{
    public function __construct(private readonly InventoryMovementService $movements) {}

    public function receive(PurchaseOrderReceiptItem $receiptItem, User $actor, ?Request $request = null): InventoryBatch
    {
        $receiptItem->loadMissing(['receipt.order.supplier', 'item']);
        $receipt = $receiptItem->receipt;
        $item = $receiptItem->item;
        $location = $this->location($receipt->unit_id, $actor);
        $batch = $this->batch($receiptItem, $location->id, $actor);

        $movement = $this->movements->entry($item, [
            'unit_id' => $receipt->unit_id,
            'batch_id' => $batch->id,
            'location_id' => $location->id,
            'quantity' => (float) $receiptItem->accepted_quantity,
            'unit_cost' => $receiptItem->unit_cost,
            'reference_type' => $receiptItem::class,
            'reference_id' => $receiptItem->id,
            'reason' => 'Recebimento de compra '.$receipt->receipt_number,
            'occurred_at' => $receipt->received_at ?? now(),
            'metadata' => [
                'supplier_id' => $receipt->supplier_id,
                'purchase_order_id' => $receipt->purchase_order_id,
                'purchase_receipt_id' => $receipt->id,
                'purchase_receipt_item_id' => $receiptItem->id,
                'document_number' => $receipt->document_number,
                'unit_cost' => $receiptItem->unit_cost,
            ],
        ], $actor, $request);

        $traceEvent = InventoryBatchTraceEvent::query()
            ->where('movement_id', $movement->id)
            ->latest('id')
            ->first();

        if ($traceEvent) {
            $traceEvent->forceFill(['metadata' => array_merge($movement->metadata ?? [], ['movement_type' => 'entry'])])->save();
        }

        if ($receiptItem->expiration_date?->isPast()) {
            $batch->forceFill(['status' => InventoryBatchStatus::Quarantined->value])->save();
        }

        return $batch->refresh();
    }

    private function batch(PurchaseOrderReceiptItem $receiptItem, int $locationId, User $actor): InventoryBatch
    {
        $receipt = $receiptItem->receipt;
        $query = InventoryBatch::query()
            ->where('unit_id', $receipt->unit_id)
            ->where('item_id', $receiptItem->item_id)
            ->where('supplier_id', $receipt->supplier_id)
            ->where('location_id', $locationId)
            ->where('batch_number', $receiptItem->batch_number ?: 'PO-'.$receipt->receipt_number.'-'.$receiptItem->id);

        return $query->firstOrCreate([], [
            'unit_id' => $receipt->unit_id,
            'item_id' => $receiptItem->item_id,
            'supplier_id' => $receipt->supplier_id,
            'location_id' => $locationId,
            'batch_number' => $receiptItem->batch_number ?: 'PO-'.$receipt->receipt_number.'-'.$receiptItem->id,
            'manufacture_date' => $receiptItem->manufacture_date,
            'expiration_date' => $receiptItem->expiration_date,
            'quantity_available' => 0,
            'quantity_reserved' => 0,
            'unit_cost' => $receiptItem->unit_cost ?? 0,
            'status' => InventoryBatchStatus::Available->value,
            'metadata' => ['source' => 'purchase_receipt', 'receipt_item_id' => $receiptItem->id],
            'created_by' => $actor->id,
            'updated_by' => $actor->id,
        ]);
    }

    private function location(int $unitId, User $actor): InventoryLocation
    {
        return InventoryLocation::query()
            ->where('unit_id', $unitId)
            ->active()
            ->orderByRaw("case when location_type = 'warehouse' then 0 else 1 end")
            ->first()
            ?: InventoryLocation::query()->create([
                'unit_id' => $unitId,
                'name' => 'Almoxarifado compras',
                'code' => 'COMPRAS',
                'location_type' => InventoryLocationType::Warehouse->value,
                'active' => true,
                'metadata' => ['created_for' => 'purchase_receiving'],
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
            ]);
    }
}
