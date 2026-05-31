<?php

namespace App\Modules\Purchases\Services;

use App\Modules\Purchases\Enums\PurchaseOrderPriority;
use App\Modules\Purchases\Enums\PurchaseOrderStatus;
use App\Modules\Purchases\Enums\PurchaseReceiptStatus;
use App\Modules\Purchases\Enums\SupplierQualificationStatus;
use App\Modules\Purchases\Models\PurchaseOrder;
use App\Modules\Purchases\Models\PurchaseOrderReceipt;
use App\Modules\Purchases\Models\PurchaseSupplierQualification;

class PurchaseDashboardService
{
    public function __construct(private readonly PurchaseSuggestionService $suggestions) {}

    public function metrics(?int $unitId = null): array
    {
        $unitId ??= session('current_unit_id');

        return [
            'open_orders' => PurchaseOrder::query()->where('unit_id', $unitId)->open()->count(),
            'pending_approval' => PurchaseOrder::query()->where('unit_id', $unitId)->pendingApproval()->count(),
            'late_orders' => PurchaseOrder::query()->where('unit_id', $unitId)->overdue()->count(),
            'pending_receipts' => PurchaseOrderReceipt::query()->where('unit_id', $unitId)->where('status', PurchaseReceiptStatus::Draft->value)->count(),
            'emergency_orders' => PurchaseOrder::query()->where('unit_id', $unitId)->where('priority', PurchaseOrderPriority::Emergency->value)->whereNotIn('status', [PurchaseOrderStatus::Cancelled->value, PurchaseOrderStatus::Closed->value])->count(),
            'suspended_suppliers' => PurchaseSupplierQualification::query()->where(fn ($q) => $q->whereNull('unit_id')->orWhere('unit_id', $unitId))->where('status', SupplierQualificationStatus::Suspended->value)->distinct('supplier_id')->count('supplier_id'),
            'items_below_minimum' => $this->suggestions->suggestions($unitId)->count(),
            'monthly_purchase_value' => (float) PurchaseOrder::query()->where('unit_id', $unitId)->whereMonth('approved_at', now()->month)->whereYear('approved_at', now()->year)->sum('total'),
        ];
    }
}
