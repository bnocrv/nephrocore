<?php

namespace App\Modules\Purchases\Services;

use App\Models\User;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Core\Services\NotificationService;
use App\Modules\Inventory\Models\InventorySupplier;
use App\Modules\Purchases\Enums\SupplierQualificationStatus;
use App\Modules\Purchases\Models\PurchaseSupplierQualification;
use Illuminate\Http\Request;

class SupplierQualificationService
{
    public function __construct(private readonly AuditLogger $audit, private readonly NotificationService $notifications) {}

    public function qualify(InventorySupplier $supplier, array $data, User $actor, ?Request $request = null): PurchaseSupplierQualification
    {
        $status = SupplierQualificationStatus::tryFrom($data['status'] ?? '') ?? SupplierQualificationStatus::Pending;
        $qualification = $supplier->qualifications()->create($data + [
            'unit_id' => $data['unit_id'] ?? session('current_unit_id'),
            'approved_by' => $status === SupplierQualificationStatus::Approved ? $actor->id : null,
            'qualified_at' => $data['qualified_at'] ?? ($status === SupplierQualificationStatus::Approved ? today() : null),
            'created_by' => $actor->id,
            'updated_by' => $actor->id,
        ]);

        $this->audit->success('purchases.supplier_qualification_'.$status->value, $qualification, $this->meta($qualification), $request);

        if ($status === SupplierQualificationStatus::Suspended) {
            $this->notifications->notifyPermission('supplier_qualifications.view', [
                'title' => 'Fornecedor suspenso',
                'message' => $supplier->trade_name ?: $supplier->legal_name,
                'category' => 'inventory',
                'severity' => 'warning',
                'unit_id' => $qualification->unit_id,
                'metadata' => $this->meta($qualification),
            ]);
        }

        return $qualification->refresh();
    }

    public function supplierHasApprovedQualification(InventorySupplier $supplier, ?int $unitId = null): bool
    {
        return $supplier->qualifications()
            ->when($unitId, fn ($query) => $query->where(fn ($q) => $q->whereNull('unit_id')->orWhere('unit_id', $unitId)))
            ->current()
            ->exists();
    }

    public function supplierIsSuspended(InventorySupplier $supplier, ?int $unitId = null): bool
    {
        return $supplier->qualifications()
            ->when($unitId, fn ($query) => $query->where(fn ($q) => $q->whereNull('unit_id')->orWhere('unit_id', $unitId)))
            ->suspended()
            ->exists();
    }

    private function meta(PurchaseSupplierQualification $qualification): array
    {
        return ['qualification_id' => $qualification->id, 'supplier_id' => $qualification->supplier_id, 'unit_id' => $qualification->unit_id, 'status' => $qualification->status?->value, 'risk_level' => $qualification->risk_level?->value];
    }
}
