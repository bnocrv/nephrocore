<?php

namespace App\Modules\Dialysis\Services;

use App\Modules\Clinical\Models\Patient;
use App\Modules\Dialysis\Models\DialysisPrescription;
use Illuminate\Pagination\LengthAwarePaginator;

class DialysisPrescriptionSearchService
{
    public function prescriptions(Patient $patient, array $filters = []): LengthAwarePaginator
    {
        return DialysisPrescription::query()
            ->with('sessionApplications')
            ->where('patient_id', $patient->id)
            ->forCurrentUnit()
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->when(($filters['current'] ?? null) === '1', fn ($query) => $query->where('is_current', true))
            ->when(($filters['expired'] ?? null) === '1', fn ($query) => $query->expired())
            ->when(($filters['review'] ?? null) === '1', fn ($query) => $query->requiringReview())
            ->latest('prescribed_at')
            ->paginate(12)
            ->withQueryString();
    }
}
