<?php

namespace App\Modules\Purchases\Services;

use App\Models\User;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Purchases\Enums\PurchaseOrderStatus;
use App\Modules\Purchases\Models\PurchaseOrder;
use App\Modules\Purchases\Models\PurchaseOrderItem;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class PurchaseOrderItemService
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function add(PurchaseOrder $order, array $data, User $actor, ?Request $request = null): PurchaseOrderItem
    {
        $this->assertEditable($order);
        $item = $order->items()->create($this->payload($data) + ['created_by' => $actor->id, 'updated_by' => $actor->id]);
        $this->recalculate($order);
        $this->audit->success('purchases.order_item_created', $item, $this->meta($item), $request);

        return $item->refresh();
    }

    public function update(PurchaseOrderItem $item, array $data, User $actor, ?Request $request = null): PurchaseOrderItem
    {
        $this->assertEditable($item->order);
        $item->fill($this->payload($data + $item->toArray()) + ['updated_by' => $actor->id])->save();
        $this->recalculate($item->order);
        $this->audit->success('purchases.order_item_updated', $item, $this->meta($item), $request);

        return $item->refresh();
    }

    public function recalculate(PurchaseOrder $order): void
    {
        $subtotal = (float) $order->items()->sum('total_price');
        $order->forceFill([
            'subtotal' => $subtotal,
            'total' => $subtotal - (float) $order->discount_total + (float) $order->tax_total + (float) $order->shipping_total,
        ])->save();
    }

    private function payload(array $data): array
    {
        $quantity = (float) ($data['requested_quantity'] ?? 0);
        $unitPrice = (float) ($data['unit_price'] ?? 0);

        return [
            'item_id' => $data['item_id'],
            'requested_quantity' => $quantity,
            'approved_quantity' => $data['approved_quantity'] ?? null,
            'unit_price' => $unitPrice,
            'total_price' => $quantity * $unitPrice,
            'needed_by' => $data['needed_by'] ?? null,
            'notes' => $data['notes'] ?? null,
            'metadata' => $data['metadata'] ?? null,
        ];
    }

    private function assertEditable(PurchaseOrder $order): void
    {
        if (! in_array($order->status, [PurchaseOrderStatus::Draft, PurchaseOrderStatus::PendingApproval], true)) {
            throw ValidationException::withMessages(['order' => 'Pedido aprovado ou recebido não pode ser editado livremente.']);
        }
    }

    private function meta(PurchaseOrderItem $item): array
    {
        return ['order_id' => $item->purchase_order_id, 'order_item_id' => $item->id, 'item_id' => $item->item_id, 'quantity' => $item->requested_quantity];
    }
}
