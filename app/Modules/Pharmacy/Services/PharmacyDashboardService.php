<?php

namespace App\Modules\Pharmacy\Services;

use App\Modules\Inventory\Models\InventoryItem;
use App\Modules\Inventory\Models\InventorySafetyBlock;
use App\Modules\Pharmacy\Enums\MedicationReconciliationStatus;
use App\Modules\Pharmacy\Enums\PharmacyDispensationStatus;
use App\Modules\Pharmacy\Enums\PharmacyInterventionStatus;
use App\Modules\Pharmacy\Enums\PharmacyReviewStatus;
use App\Modules\Pharmacy\Models\PharmacyDispensation;
use App\Modules\Pharmacy\Models\PharmacyIntervention;
use App\Modules\Pharmacy\Models\PharmacyMedicationReconciliation;
use App\Modules\Pharmacy\Models\PharmacyPrescriptionReview;

class PharmacyDashboardService
{
    public function metrics(?int $unitId = null): array
    {
        $unitId ??= session('current_unit_id');

        return ['pending_reviews' => PharmacyPrescriptionReview::query()->where('unit_id', $unitId)->where('status', PharmacyReviewStatus::Pending->value)->count(), 'prescriptions_with_alerts' => PharmacyPrescriptionReview::query()->where('unit_id', $unitId)->where(fn ($q) => $q->where('has_allergy_alert', true)->orWhere('has_interaction_alert', true)->orWhere('has_dosage_alert', true))->count(), 'pending_dispensations' => PharmacyDispensation::query()->where('unit_id', $unitId)->whereIn('status', [PharmacyDispensationStatus::Requested->value, PharmacyDispensationStatus::Separated->value])->count(), 'today_dispensations' => PharmacyDispensation::query()->where('unit_id', $unitId)->whereDate('dispensed_at', today())->count(), 'open_interventions' => PharmacyIntervention::query()->where('unit_id', $unitId)->whereIn('status', [PharmacyInterventionStatus::Open->value, PharmacyInterventionStatus::WaitingResponse->value])->count(), 'unavailable_medications' => InventoryItem::query()->where('unit_id', $unitId)->active()->where('medication', true)->whereDoesntHave('batches', fn ($q) => $q->where('quantity_available', '>', 0))->count(), 'controlled_dispensed' => PharmacyDispensation::query()->where('unit_id', $unitId)->whereDate('dispensed_at', today())->whereHas('items.inventoryItem', fn ($q) => $q->where('controlled', true))->count(), 'pending_reconciliations' => PharmacyMedicationReconciliation::query()->where('unit_id', $unitId)->whereIn('status', [MedicationReconciliationStatus::Draft->value, MedicationReconciliationStatus::PendingReview->value])->count(), 'blocked_medications' => InventorySafetyBlock::query()->where('unit_id', $unitId)->where('status', 'active')->whereHas('item', fn ($q) => $q->where('medication', true))->count()];
    }
}
