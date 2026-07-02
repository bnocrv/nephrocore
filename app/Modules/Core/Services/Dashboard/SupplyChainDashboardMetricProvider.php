<?php

namespace App\Modules\Core\Services\Dashboard;

use App\Modules\Consumptions\Models\PatientConsumption;
use App\Modules\Inventory\Enums\InventoryBatchStatus;
use App\Modules\Inventory\Models\InventoryBatch;
use App\Modules\Inventory\Models\InventoryBatchRecall;
use App\Modules\Inventory\Models\InventoryBatchTraceEvent;
use App\Modules\Inventory\Models\InventoryCount;
use App\Modules\Inventory\Models\InventoryDisposalRecord;
use App\Modules\Inventory\Models\InventoryItem;
use App\Modules\Inventory\Models\InventoryMovement;
use App\Modules\Inventory\Models\InventoryRecallAlert;
use App\Modules\Inventory\Models\InventorySafetyBlock;
use App\Modules\Inventory\Models\InventoryTransferRequest;
use App\Modules\Pharmacy\Enums\MedicationReconciliationStatus;
use App\Modules\Pharmacy\Enums\PharmacyDispensationStatus;
use App\Modules\Pharmacy\Enums\PharmacyInterventionStatus;
use App\Modules\Pharmacy\Enums\PharmacyReviewStatus;
use App\Modules\Pharmacy\Models\PharmacyDispensation;
use App\Modules\Pharmacy\Models\PharmacyIntervention;
use App\Modules\Pharmacy\Models\PharmacyMedicationReconciliation;
use App\Modules\Pharmacy\Models\PharmacyPrescriptionReview;
use App\Modules\Purchases\Enums\PurchaseOrderStatus;
use App\Modules\Purchases\Enums\PurchaseReceiptStatus;
use App\Modules\Purchases\Enums\SupplierQualificationStatus;
use App\Modules\Purchases\Models\PurchaseOrder;
use App\Modules\Purchases\Models\PurchaseOrderReceipt;
use App\Modules\Purchases\Models\PurchaseSupplierQualification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SupplyChainDashboardMetricProvider
{
    public function metrics(): array
    {
        return [
            ['key' => 'inventory_low_stock', 'title' => 'Estoque baixo', 'value' => (string) $this->inventoryLowStockCount(), 'variation' => 'real', 'description' => 'Itens com saldo igual ou abaixo do mínimo.', 'icon' => 'package-x', 'tone' => 'amber', 'permission' => 'inventory_alerts.view'],
            ['key' => 'inventory_expiring_batches', 'title' => 'Lotes a vencer', 'value' => (string) $this->inventoryExpiringBatchCount(), 'variation' => '45 dias', 'description' => 'Lotes com validade próxima.', 'icon' => 'calendar-clock', 'tone' => 'orange', 'permission' => 'inventory_batches.view'],
            ['key' => 'inventory_hd_consumption', 'title' => 'Consumo HD', 'value' => (string) $this->inventoryHdConsumptionCount(), 'variation' => 'mês', 'description' => 'Movimentos de consumo vinculados a sessões HD.', 'icon' => 'heart-pulse', 'tone' => 'blue', 'permission' => 'inventory_movements.view'],
            ['key' => 'patient_consumptions_today', 'title' => 'Consumo paciente', 'value' => (string) (class_exists(PatientConsumption::class) ? PatientConsumption::query()->whereDate('occurred_at', today())->count() : 0), 'variation' => 'hoje', 'description' => 'Consumos registrados ou confirmados por paciente e sessão.', 'icon' => 'clipboard-check', 'tone' => 'emerald', 'permission' => 'patient_consumptions.dashboard'],
            ['key' => 'inventory_pending_transfers', 'title' => 'Transferências estoque', 'value' => (string) $this->inventoryPendingTransferCount(), 'variation' => 'pendentes', 'description' => 'Transferências aguardando aprovação.', 'icon' => 'truck', 'tone' => 'amber', 'permission' => 'inventory_transfers.view'],
            ['key' => 'inventory_count_differences', 'title' => 'Divergências estoque', 'value' => (string) $this->inventoryCountDifferenceCount(), 'variation' => 'inventário', 'description' => 'Contagens com diferença ainda sem ajuste.', 'icon' => 'clipboard-list', 'tone' => 'red', 'permission' => 'inventory_counts.view'],
            ['key' => 'inventory_open_recalls', 'title' => 'Recalls abertos', 'value' => (string) $this->inventoryOpenRecallCount(), 'variation' => 'sanitário', 'description' => 'Recalls e bloqueios sanitários ainda abertos.', 'icon' => 'shield-alert', 'tone' => 'red', 'permission' => 'inventory_recalls.view'],
            ['key' => 'inventory_quarantined_batches', 'title' => 'Lotes em quarentena', 'value' => (string) $this->inventoryQuarantinedBatchCount(), 'variation' => 'bloqueados', 'description' => 'Lotes impedidos para consumo ou transferência.', 'icon' => 'lock', 'tone' => 'amber', 'permission' => 'inventory_traceability.view'],
            ['key' => 'inventory_exposed_patients', 'title' => 'Pacientes expostos', 'value' => (string) $this->inventoryExposedPatientCount(), 'variation' => 'rastreio', 'description' => 'Pacientes com consumo rastreado por lote.', 'icon' => 'users-round', 'tone' => 'orange', 'permission' => 'inventory_traceability.patient_exposure'],
            ['key' => 'inventory_incomplete_traceability', 'title' => 'Rastro incompleto', 'value' => (string) $this->inventoryIncompleteTraceabilityCount(), 'variation' => 'lotes', 'description' => 'Lotes sem evento de rastreabilidade registrado.', 'icon' => 'route', 'tone' => 'slate', 'permission' => 'inventory_traceability.view'],
            ['key' => 'inventory_expired_consumed', 'title' => 'Vencidos consumidos', 'value' => (string) $this->inventoryExpiredConsumedCount(), 'variation' => 'override', 'description' => 'Consumos vinculados a lotes vencidos.', 'icon' => 'alert-triangle', 'tone' => 'red', 'permission' => 'inventory_traceability.reports'],
            ['key' => 'inventory_safety_blocks', 'title' => 'Bloqueios sanitários', 'value' => (string) InventorySafetyBlock::query()->where('status', 'active')->count(), 'variation' => 'ativos', 'description' => 'Lotes bloqueados por validade, recall ou quarentena.', 'icon' => 'lock', 'tone' => 'red', 'permission' => 'inventory_safety.view'],
            ['key' => 'inventory_recall_patients', 'title' => 'Pacientes em recall', 'value' => (string) InventoryRecallAlert::query()->where('status', 'open')->sum('patients_impacted_count'), 'variation' => 'impacto', 'description' => 'Pacientes potencialmente impactados por recalls abertos.', 'icon' => 'users-round', 'tone' => 'orange', 'permission' => 'inventory_recall_alerts.patient_exposure'],
            ['key' => 'inventory_monthly_disposal', 'title' => 'Descarte estoque', 'value' => (string) InventoryDisposalRecord::query()->where('disposed_at', '>=', now()->startOfMonth())->sum('quantity'), 'variation' => 'mês', 'description' => 'Quantidade descartada com movimento auditado.', 'icon' => 'trash-2', 'tone' => 'slate', 'permission' => 'inventory_safety.view'],
            ['key' => 'purchase_pending_orders', 'title' => 'Compras pendentes', 'value' => (string) $this->purchasePendingOrdersCount(), 'variation' => 'aprovação', 'description' => 'Pedidos aguardando aprovação.', 'icon' => 'shopping-cart', 'tone' => 'amber', 'permission' => 'purchase_orders.view'],
            ['key' => 'purchase_late_orders', 'title' => 'Compras atrasadas', 'value' => (string) $this->purchaseLateOrdersCount(), 'variation' => 'entrega', 'description' => 'Pedidos abertos com entrega esperada vencida.', 'icon' => 'calendar-x', 'tone' => 'red', 'permission' => 'purchase_orders.view'],
            ['key' => 'purchase_receipts_today', 'title' => 'Recebimentos hoje', 'value' => (string) $this->purchaseReceiptsTodayCount(), 'variation' => 'dia', 'description' => 'Recebimentos lançados no dia.', 'icon' => 'package-check', 'tone' => 'emerald', 'permission' => 'purchase_receipts.view'],
            ['key' => 'purchase_critical_items', 'title' => 'Itens críticos compra', 'value' => (string) $this->purchaseCriticalItemsCount(), 'variation' => 'mínimo', 'description' => 'Itens críticos abaixo do mínimo.', 'icon' => 'package-x', 'tone' => 'red', 'permission' => 'purchase_suggestions.view'],
            ['key' => 'purchase_supplier_pending', 'title' => 'Fornecedores pendentes', 'value' => (string) $this->purchaseSupplierPendingCount(), 'variation' => 'qualificação', 'description' => 'Fornecedores com qualificação pendente, expirada ou suspensa.', 'icon' => 'building-2', 'tone' => 'amber', 'permission' => 'supplier_qualifications.view'],
            ['key' => 'purchase_monthly_amount', 'title' => 'Comprado no mês', 'value' => 'R$ '.number_format($this->purchaseMonthlyAmount(), 0, ',', '.'), 'variation' => 'aprovado', 'description' => 'Valor total aprovado no mês corrente.', 'icon' => 'receipt', 'tone' => 'blue', 'permission' => 'purchases.dashboard'],
            ['key' => 'pharmacy_pending_reviews', 'title' => 'Revisões farmácia', 'value' => (string) $this->pharmacyPendingReviewsCount(), 'variation' => 'pendentes', 'description' => 'Prescrições aguardando revisão farmacêutica.', 'icon' => 'pill', 'tone' => 'amber', 'permission' => 'pharmacy_reviews.view'],
            ['key' => 'pharmacy_alert_prescriptions', 'title' => 'Alertas farmácia', 'value' => (string) $this->pharmacyAlertReviewsCount(), 'variation' => 'clínico', 'description' => 'Revisões com alergia, interação ou dose.', 'icon' => 'shield-alert', 'tone' => 'red', 'permission' => 'pharmacy_reviews.view'],
            ['key' => 'pharmacy_pending_dispensations', 'title' => 'Dispensações pendentes', 'value' => (string) $this->pharmacyPendingDispensationsCount(), 'variation' => 'fila', 'description' => 'Dispensações solicitadas ou separadas.', 'icon' => 'package-check', 'tone' => 'blue', 'permission' => 'pharmacy_dispensations.view'],
            ['key' => 'pharmacy_today_dispensations', 'title' => 'Dispensações hoje', 'value' => (string) $this->pharmacyTodayDispensationsCount(), 'variation' => 'dia', 'description' => 'Dispensações realizadas hoje.', 'icon' => 'calendar-check', 'tone' => 'emerald', 'permission' => 'pharmacy_dispensations.view'],
            ['key' => 'pharmacy_open_interventions', 'title' => 'Intervenções abertas', 'value' => (string) $this->pharmacyOpenInterventionsCount(), 'variation' => 'farmácia', 'description' => 'Intervenções aguardando resposta ou resolução.', 'icon' => 'message-square-warning', 'tone' => 'amber', 'permission' => 'pharmacy_interventions.view'],
            ['key' => 'pharmacy_pending_reconciliations', 'title' => 'Conciliações pendentes', 'value' => (string) $this->pharmacyPendingReconciliationsCount(), 'variation' => 'medicação', 'description' => 'Conciliações em rascunho ou revisão.', 'icon' => 'clipboard-list', 'tone' => 'slate', 'permission' => 'medication_reconciliations.view'],
        ];
    }

    public function inventoryLowStockCount(): int
    {
        if (! $this->inventoryReady()) {
            return 0;
        }

        return $this->lowStockItemCount(requireMinimumStock: true);
    }

    public function inventoryExpiringBatchCount(): int
    {
        return $this->inventoryReady() ? InventoryBatch::query()->forCurrentUnit()->whereBetween('expiration_date', [today(), today()->addDays(45)])->where('quantity_available', '>', 0)->count() : 0;
    }

    private function inventoryReady(): bool
    {
        try {
            return Schema::hasTable('inventory_items') && Schema::hasTable('inventory_batches');
        } catch (\Throwable) {
            return false;
        }
    }

    private function inventoryTraceReady(): bool
    {
        try {
            return $this->inventoryReady() && Schema::hasTable('inventory_batch_trace_events') && Schema::hasTable('inventory_batch_recalls');
        } catch (\Throwable) {
            return false;
        }
    }

    private function inventoryHdConsumptionCount(): int
    {
        return $this->inventoryReady() && Schema::hasTable('inventory_movements') ? InventoryMovement::query()->forCurrentUnit()->whereNotNull('hemodialysis_session_id')->where('occurred_at', '>=', now()->startOfMonth())->count() : 0;
    }

    private function inventoryPendingTransferCount(): int
    {
        return $this->inventoryReady() && Schema::hasTable('inventory_transfer_requests') ? InventoryTransferRequest::query()->forCurrentUnit()->where('status', 'requested')->count() : 0;
    }

    private function inventoryCountDifferenceCount(): int
    {
        return $this->inventoryReady() && Schema::hasTable('inventory_counts') ? InventoryCount::query()->forCurrentUnit()->where('difference', '!=', 0)->whereNull('adjustment_movement_id')->count() : 0;
    }

    private function inventoryOpenRecallCount(): int
    {
        return $this->inventoryTraceReady() ? InventoryBatchRecall::query()->forCurrentUnit()->open()->count() : 0;
    }

    private function inventoryQuarantinedBatchCount(): int
    {
        return $this->inventoryReady() ? InventoryBatch::query()->forCurrentUnit()->whereIn('status', [InventoryBatchStatus::Quarantined->value, InventoryBatchStatus::Blocked->value])->count() : 0;
    }

    private function inventoryExposedPatientCount(): int
    {
        return $this->inventoryTraceReady() ? InventoryBatchTraceEvent::query()->forCurrentUnit()->whereNotNull('patient_id')->distinct('patient_id')->count('patient_id') : 0;
    }

    private function inventoryIncompleteTraceabilityCount(): int
    {
        return $this->inventoryTraceReady() ? InventoryBatch::query()->forCurrentUnit()->whereDoesntHave('traceEvents')->count() : 0;
    }

    private function inventoryExpiredConsumedCount(): int
    {
        return $this->inventoryReady() && Schema::hasTable('inventory_movements') ? InventoryMovement::query()->forCurrentUnit()->where('movement_type', 'consumption')->whereHas('batch', fn ($q) => $q->whereDate('expiration_date', '<', now()))->count() : 0;
    }

    private function purchasesReady(): bool
    {
        try {
            return Schema::hasTable('purchase_orders') && Schema::hasTable('purchase_order_receipts');
        } catch (\Throwable) {
            return false;
        }
    }

    private function purchasePendingOrdersCount(): int
    {
        return $this->purchasesReady() ? PurchaseOrder::query()->forCurrentUnit()->where('status', PurchaseOrderStatus::PendingApproval->value)->count() : 0;
    }

    private function purchaseLateOrdersCount(): int
    {
        return $this->purchasesReady() ? PurchaseOrder::query()->forCurrentUnit()->overdue()->count() : 0;
    }

    private function purchaseReceiptsTodayCount(): int
    {
        return $this->purchasesReady() ? PurchaseOrderReceipt::query()->forCurrentUnit()->where('status', PurchaseReceiptStatus::Posted->value)->whereDate('posted_at', today())->count() : 0;
    }

    private function purchaseCriticalItemsCount(): int
    {
        return $this->inventoryReady() ? $this->lowStockItemCount(dialysisOnly: true) : 0;
    }

    private function lowStockItemCount(bool $dialysisOnly = false, bool $requireMinimumStock = false): int
    {
        $unitId = session('current_unit_id');
        $items = InventoryItem::query()
            ->where('inventory_items.active', true)
            ->when($unitId, fn ($query, int $unitId) => $query->where('inventory_items.unit_id', $unitId))
            ->when($dialysisOnly, fn ($query) => $query->where('inventory_items.dialysis_supply', true))
            ->when($requireMinimumStock, fn ($query) => $query->whereNotNull('inventory_items.minimum_stock'))
            ->leftJoin('inventory_batches', function ($join) use ($unitId): void {
                $join->on('inventory_batches.item_id', '=', 'inventory_items.id')
                    ->whereNull('inventory_batches.deleted_at');

                if ($unitId) {
                    $join->where('inventory_batches.unit_id', $unitId);
                }
            })
            ->selectRaw('inventory_items.id')
            ->groupBy('inventory_items.id', 'inventory_items.minimum_stock')
            ->havingRaw('coalesce(sum(inventory_batches.quantity_available), 0) <= coalesce(inventory_items.minimum_stock, 0)');

        return (int) DB::query()->fromSub($items, 'low_stock_items')->count();
    }

    private function purchaseSupplierPendingCount(): int
    {
        return Schema::hasTable('purchase_supplier_qualifications') ? PurchaseSupplierQualification::query()->where(fn ($q) => $q->whereNull('unit_id')->orWhere('unit_id', session('current_unit_id')))->whereIn('status', [SupplierQualificationStatus::Pending->value, SupplierQualificationStatus::Expired->value, SupplierQualificationStatus::Suspended->value])->distinct('supplier_id')->count('supplier_id') : 0;
    }

    private function purchaseMonthlyAmount(): float
    {
        return $this->purchasesReady() ? (float) PurchaseOrder::query()->forCurrentUnit()->whereMonth('approved_at', now()->month)->whereYear('approved_at', now()->year)->sum('total') : 0.0;
    }

    private function pharmacyReady(): bool
    {
        try {
            return Schema::hasTable('pharmacy_prescription_reviews') && Schema::hasTable('pharmacy_dispensations');
        } catch (\Throwable) {
            return false;
        }
    }

    private function pharmacyPendingReviewsCount(): int
    {
        return $this->pharmacyReady() ? PharmacyPrescriptionReview::query()->forCurrentUnit()->where('status', PharmacyReviewStatus::Pending->value)->count() : 0;
    }

    private function pharmacyAlertReviewsCount(): int
    {
        return $this->pharmacyReady() ? PharmacyPrescriptionReview::query()->forCurrentUnit()->where(fn ($q) => $q->where('has_allergy_alert', true)->orWhere('has_interaction_alert', true)->orWhere('has_dosage_alert', true))->count() : 0;
    }

    private function pharmacyPendingDispensationsCount(): int
    {
        return $this->pharmacyReady() ? PharmacyDispensation::query()->forCurrentUnit()->whereIn('status', [PharmacyDispensationStatus::Requested->value, PharmacyDispensationStatus::Separated->value])->count() : 0;
    }

    private function pharmacyTodayDispensationsCount(): int
    {
        return $this->pharmacyReady() ? PharmacyDispensation::query()->forCurrentUnit()->whereDate('dispensed_at', today())->count() : 0;
    }

    private function pharmacyOpenInterventionsCount(): int
    {
        return $this->pharmacyReady() ? PharmacyIntervention::query()->forCurrentUnit()->whereIn('status', [PharmacyInterventionStatus::Open->value, PharmacyInterventionStatus::WaitingResponse->value])->count() : 0;
    }

    private function pharmacyPendingReconciliationsCount(): int
    {
        return $this->pharmacyReady() ? PharmacyMedicationReconciliation::query()->forCurrentUnit()->whereIn('status', [MedicationReconciliationStatus::Draft->value, MedicationReconciliationStatus::PendingReview->value])->count() : 0;
    }
}
