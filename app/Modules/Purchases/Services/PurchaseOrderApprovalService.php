<?php

namespace App\Modules\Purchases\Services;

use App\Models\User;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Core\Services\NotificationService;
use App\Modules\Purchases\Enums\PurchaseOrderItemStatus;
use App\Modules\Purchases\Enums\PurchaseOrderStatus;
use App\Modules\Purchases\Models\PurchaseOrder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PurchaseOrderApprovalService
{
    public function __construct(private readonly AuditLogger $audit, private readonly NotificationService $notifications) {}

    public function approve(PurchaseOrder $order, User $actor, ?Request $request = null): PurchaseOrder
    {
        if ($order->status !== PurchaseOrderStatus::PendingApproval) {
            throw ValidationException::withMessages(['status' => 'Somente pedidos aguardando aprovação podem ser aprovados.']);
        }

        return DB::transaction(function () use ($order, $actor, $request): PurchaseOrder {
            foreach ($order->items as $item) {
                $item->forceFill([
                    'approved_quantity' => $item->approved_quantity ?? $item->requested_quantity,
                    'status' => PurchaseOrderItemStatus::Approved->value,
                    'updated_by' => $actor->id,
                ])->save();
            }

            $order->forceFill(['status' => PurchaseOrderStatus::Approved->value, 'approved_at' => now(), 'approved_by' => $actor->id, 'updated_by' => $actor->id])->save();
            $this->audit->success('purchases.order_approved', $order, ['order_id' => $order->id, 'unit_id' => $order->unit_id, 'total' => (float) $order->total], $request);
            $this->notifications->notifyPermission('purchase_orders.view', ['title' => 'Pedido aprovado', 'message' => $order->order_number, 'category' => 'inventory', 'severity' => 'info', 'unit_id' => $order->unit_id, 'metadata' => ['order_id' => $order->id]]);

            return $order->refresh();
        });
    }
}
