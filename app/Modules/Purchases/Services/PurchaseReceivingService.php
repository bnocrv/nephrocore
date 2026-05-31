<?php

namespace App\Modules\Purchases\Services;

use App\Models\User;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Core\Services\NotificationService;
use App\Modules\Purchases\Enums\PurchaseOrderItemStatus;
use App\Modules\Purchases\Enums\PurchaseOrderStatus;
use App\Modules\Purchases\Enums\PurchaseReceiptItemStatus;
use App\Modules\Purchases\Models\PurchaseOrder;
use App\Modules\Purchases\Models\PurchaseOrderReceipt;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PurchaseReceivingService
{
    public function __construct(
        private readonly PurchaseStockIntegrationService $stock,
        private readonly AuditLogger $audit,
        private readonly NotificationService $notifications,
    ) {}

    public function post(PurchaseOrder $order, PurchaseOrderReceipt $receipt, array $items, User $actor, ?Request $request = null): PurchaseOrderReceipt
    {
        if (! in_array($order->status, [PurchaseOrderStatus::Approved, PurchaseOrderStatus::PartiallyReceived], true)) {
            throw ValidationException::withMessages(['order' => 'Recebimento exige pedido aprovado ou parcialmente recebido.']);
        }

        return DB::transaction(function () use ($order, $receipt, $items, $actor, $request): PurchaseOrderReceipt {
            foreach ($items as $data) {
                $orderItem = $order->items()->with('item')->findOrFail($data['purchase_order_item_id']);
                $quantity = (float) $data['received_quantity'];
                $remaining = max(0, (float) ($orderItem->approved_quantity ?? $orderItem->requested_quantity) - (float) $orderItem->received_quantity);
                if ($quantity > $remaining && ! $actor->hasPermission('purchase_receipts.post')) {
                    throw ValidationException::withMessages(['received_quantity' => 'Recebimento acima do aprovado exige permissão de lançamento.']);
                }

                $expired = ! empty($data['expiration_date']) && Carbon::parse($data['expiration_date'])->isPast();
                $accepted = $expired ? 0 : $quantity;
                $receiptItem = $receipt->receiptItems()->create([
                    'purchase_order_item_id' => $orderItem->id,
                    'item_id' => $orderItem->item_id,
                    'status' => $expired ? PurchaseReceiptItemStatus::Quarantined->value : PurchaseReceiptItemStatus::Accepted->value,
                    'received_quantity' => $quantity,
                    'accepted_quantity' => $accepted,
                    'rejected_quantity' => $expired ? $quantity : 0,
                    'unit_cost' => $data['unit_cost'] ?? $orderItem->unit_price,
                    'batch_number' => $data['batch_number'] ?? null,
                    'manufacture_date' => $data['manufacture_date'] ?? null,
                    'expiration_date' => $data['expiration_date'] ?? null,
                    'rejection_reason' => $expired ? 'Validade expirada no recebimento.' : null,
                    'notes' => $data['notes'] ?? null,
                    'created_by' => $actor->id,
                    'updated_by' => $actor->id,
                ]);

                if ($orderItem->item->requires_batch && blank($receiptItem->batch_number)) {
                    $receiptItem->forceFill(['batch_number' => 'PO-'.$receipt->receipt_number.'-'.$receiptItem->id])->save();
                }

                if ($accepted > 0 || $expired) {
                    $batch = $this->stock->receive($receiptItem->refresh(), $actor, $request);
                    $receiptItem->forceFill(['batch_id' => $batch->id])->save();
                }

                $orderItem->increment('received_quantity', $quantity);
                $target = (float) ($orderItem->approved_quantity ?? $orderItem->requested_quantity);
                $orderItem->forceFill(['status' => (float) $orderItem->refresh()->received_quantity >= $target ? PurchaseOrderItemStatus::Received->value : PurchaseOrderItemStatus::PartiallyReceived->value, 'updated_by' => $actor->id])->save();

                if ($expired) {
                    $this->notifications->notifyPermission('purchase_receipts.view', ['title' => 'Item recebido vencido', 'message' => $orderItem->item->name, 'category' => 'inventory', 'severity' => 'warning', 'unit_id' => $order->unit_id, 'metadata' => ['receipt_item_id' => $receiptItem->id]]);
                }
            }

            $receipt->forceFill(['status' => 'posted', 'posted_at' => now(), 'posted_by' => $actor->id, 'updated_by' => $actor->id])->save();
            $this->refreshOrderStatus($order, $actor);
            $this->audit->success('purchases.receipt_posted', $receipt, ['receipt_id' => $receipt->id, 'order_id' => $order->id, 'unit_id' => $order->unit_id], $request);

            return $receipt->refresh();
        });
    }

    private function refreshOrderStatus(PurchaseOrder $order, User $actor): void
    {
        $order->load('items');
        $received = $order->items->sum(fn ($item) => (float) $item->received_quantity);
        $target = $order->items->sum(fn ($item) => (float) ($item->approved_quantity ?? $item->requested_quantity));
        $status = $received >= $target ? PurchaseOrderStatus::Received : PurchaseOrderStatus::PartiallyReceived;
        $order->forceFill(['status' => $status->value, 'updated_by' => $actor->id])->save();
    }
}
