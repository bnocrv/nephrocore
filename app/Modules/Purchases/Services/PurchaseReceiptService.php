<?php

namespace App\Modules\Purchases\Services;

use App\Models\User;
use App\Modules\Purchases\Enums\PurchaseReceiptStatus;
use App\Modules\Purchases\Models\PurchaseOrder;
use App\Modules\Purchases\Models\PurchaseOrderReceipt;
use Illuminate\Http\Request;

class PurchaseReceiptService
{
    public function __construct(private readonly PurchaseReceivingService $receiving) {}

    public function create(PurchaseOrder $order, array $data, User $actor, ?Request $request = null): PurchaseOrderReceipt
    {
        $receipt = $order->receipts()->create([
            'unit_id' => $order->unit_id,
            'supplier_id' => $order->supplier_id,
            'receipt_number' => $data['receipt_number'] ?? $this->nextNumber($order->unit_id),
            'status' => PurchaseReceiptStatus::Draft->value,
            'received_at' => $data['received_at'] ?? now(),
            'document_type' => $data['document_type'] ?? null,
            'document_number' => $data['document_number'] ?? null,
            'document_date' => $data['document_date'] ?? null,
            'notes' => $data['notes'] ?? null,
            'created_by' => $actor->id,
            'updated_by' => $actor->id,
        ]);

        return $this->receiving->post($order, $receipt, $data['items'] ?? [], $actor, $request);
    }

    private function nextNumber(int $unitId): string
    {
        $count = PurchaseOrderReceipt::query()->where('unit_id', $unitId)->whereDate('created_at', today())->withTrashed()->count() + 1;

        return 'RC-'.now()->format('Ymd').'-'.str_pad((string) $count, 4, '0', STR_PAD_LEFT);
    }
}
