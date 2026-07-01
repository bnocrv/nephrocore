<?php

namespace App\Modules\Purchases\Services;

use App\Models\User;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Core\Services\NotificationService;
use App\Modules\Inventory\Models\InventorySupplier;
use App\Modules\Purchases\Enums\PurchaseOrderPriority;
use App\Modules\Purchases\Enums\PurchaseOrderStatus;
use App\Modules\Purchases\Enums\PurchaseType;
use App\Modules\Purchases\Models\PurchaseOrder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PurchaseOrderService
{
    public function __construct(
        private readonly SupplierQualificationService $qualifications,
        private readonly PurchaseOrderItemService $items,
        private readonly AuditLogger $audit,
        private readonly NotificationService $notifications,
    ) {}

    public function create(array $data, User $actor, ?Request $request = null): PurchaseOrder
    {
        return DB::transaction(function () use ($data, $actor, $request): PurchaseOrder {
            $supplier = InventorySupplier::query()->findOrFail($data['supplier_id']);
            $unitId = (int) ($data['unit_id'] ?? session('current_unit_id'));
            $this->validateSupplier($supplier, $unitId);
            $this->validateEmergency($data);

            $items = $data['items'] ?? [];
            unset($data['items']);

            $order = PurchaseOrder::query()->create($data + [
                'unit_id' => $unitId,
                'order_number' => $data['order_number'] ?? $this->nextNumber($unitId),
                'status' => PurchaseOrderStatus::Draft->value,
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
            ]);

            foreach ($items as $item) {
                $this->items->add($order, $item, $actor, $request);
            }

            $this->audit->success('purchases.order_created', $order, $this->meta($order), $request);

            if (! $this->qualifications->supplierHasApprovedQualification($supplier, $unitId)) {
                $this->notifications->notifyPermission('supplier_qualifications.view', [
                    'title' => 'Fornecedor sem qualificação aprovada',
                    'message' => $supplier->trade_name ?: $supplier->legal_name,
                    'category' => 'inventory',
                    'severity' => 'warning',
                    'unit_id' => $unitId,
                    'metadata' => $this->meta($order),
                ]);
            }

            return $order->refresh();
        });
    }

    public function update(PurchaseOrder $order, array $data, User $actor, ?Request $request = null): PurchaseOrder
    {
        if (! in_array($order->status, [PurchaseOrderStatus::Draft, PurchaseOrderStatus::PendingApproval], true)) {
            throw ValidationException::withMessages(['order' => 'Pedido aprovado ou recebido não pode ser editado livremente.']);
        }
        $this->validateEmergency($data + $order->toArray());
        $oldTotal = (float) $order->total;
        $order->fill($data + ['updated_by' => $actor->id])->save();
        $this->items->recalculate($order);
        $order->refresh();

        $this->audit->success('purchases.order_updated', $order, $this->meta($order), $request);
        if ($oldTotal !== (float) $order->total) {
            $this->audit->warning('purchases.order_value_changed', $order, $this->meta($order) + ['old_total' => $oldTotal, 'new_total' => (float) $order->total], $request);
        }

        return $order;
    }

    public function submit(PurchaseOrder $order, User $actor, ?Request $request = null): PurchaseOrder
    {
        if ($order->items()->count() === 0) {
            throw ValidationException::withMessages(['items' => 'Pedido precisa ter ao menos um item.']);
        }

        $order->forceFill(['status' => PurchaseOrderStatus::PendingApproval->value, 'submitted_at' => now(), 'updated_by' => $actor->id])->save();
        $this->audit->success('purchases.order_submitted', $order, $this->meta($order), $request);
        $this->notifications->notifyPermission('purchase_orders.approve', [
            'title' => 'Pedido aguardando aprovação',
            'message' => $order->order_number,
            'category' => 'inventory',
            'severity' => $order->priority === PurchaseOrderPriority::Emergency ? 'critical' : 'info',
            'unit_id' => $order->unit_id,
            'metadata' => $this->meta($order),
        ]);

        return $order->refresh();
    }

    public function cancel(PurchaseOrder $order, User $actor, ?string $reason = null, ?Request $request = null): PurchaseOrder
    {
        if (in_array($order->status, [PurchaseOrderStatus::PartiallyReceived, PurchaseOrderStatus::Received], true)) {
            throw ValidationException::withMessages(['order' => 'Pedido recebido exige processo de estorno antes do cancelamento.']);
        }

        $order->forceFill(['status' => PurchaseOrderStatus::Cancelled->value, 'cancelled_at' => now(), 'cancelled_by' => $actor->id, 'cancellation_reason' => $reason, 'updated_by' => $actor->id])->save();
        $this->audit->warning('purchases.order_cancelled', $order, $this->meta($order), $request);

        return $order->refresh();
    }

    public function close(PurchaseOrder $order, User $actor, ?Request $request = null): PurchaseOrder
    {
        $order->forceFill(['status' => PurchaseOrderStatus::Closed->value, 'closed_at' => now(), 'updated_by' => $actor->id])->save();
        $this->audit->success('purchases.order_closed', $order, $this->meta($order), $request);

        return $order->refresh();
    }

    private function validateSupplier(InventorySupplier $supplier, int $unitId): void
    {
        if (! $supplier->active) {
            throw ValidationException::withMessages(['supplier_id' => 'Fornecedor inativo não pode receber novo pedido.']);
        }
        if ($this->qualifications->supplierIsSuspended($supplier, $unitId)) {
            throw ValidationException::withMessages(['supplier_id' => 'Fornecedor suspenso está bloqueado para novos pedidos.']);
        }
    }

    private function validateEmergency(array $data): void
    {
        $priority = PurchaseOrderPriority::tryFrom((string) ($data['priority'] ?? ''));
        $type = PurchaseType::tryFrom((string) ($data['purchase_type'] ?? ''));
        if (($priority === PurchaseOrderPriority::Emergency || $type === PurchaseType::EmergencyPurchase) && blank($data['justification'] ?? null)) {
            throw ValidationException::withMessages(['justification' => 'Compra emergencial exige justificativa.']);
        }
    }

    private function nextNumber(int $unitId): string
    {
        $count = PurchaseOrder::query()->where('unit_id', $unitId)->whereDate('created_at', today())->withTrashed()->count() + 1;

        return 'PO-'.now()->format('Ymd').'-'.str_pad((string) $count, 4, '0', STR_PAD_LEFT);
    }

    private function meta(PurchaseOrder $order): array
    {
        return ['order_id' => $order->id, 'order_number' => $order->order_number, 'supplier_id' => $order->supplier_id, 'unit_id' => $order->unit_id, 'status' => $order->status?->value, 'total' => (float) $order->total];
    }
}
