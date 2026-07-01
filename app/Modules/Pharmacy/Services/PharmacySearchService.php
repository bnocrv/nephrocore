<?php

namespace App\Modules\Pharmacy\Services;

use App\Modules\Pharmacy\Models\PharmacyDispensation;
use App\Modules\Pharmacy\Models\PharmacyIntervention;
use App\Modules\Pharmacy\Models\PharmacyMedicationReconciliation;
use App\Modules\Pharmacy\Models\PharmacyPrescriptionReview;

class PharmacySearchService
{
    public function reviews(array $f = [])
    {
        return PharmacyPrescriptionReview::query()->with(['patient', 'prescription'])->forCurrentUnit()->latest()->paginate(20)->withQueryString();
    }

    public function dispensations(array $f = [])
    {
        return PharmacyDispensation::query()->with(['patient', 'items.inventoryItem'])->forCurrentUnit()->latest()->paginate(20)->withQueryString();
    }

    public function interventions(array $f = [])
    {
        return PharmacyIntervention::query()->with(['patient', 'prescription'])->forCurrentUnit()->latest()->paginate(20)->withQueryString();
    }

    public function reconciliations(array $f = [])
    {
        return PharmacyMedicationReconciliation::query()->with('patient')->forCurrentUnit()->latest()->paginate(20)->withQueryString();
    }
}
