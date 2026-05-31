<?php

namespace App\Modules\Dialysis\Services;

use App\Modules\Dialysis\Models\DialysisPrescription;

class DialysisPrescriptionSummaryService
{
    public function patientSummary(int $patientId): array
    {
        $query = DialysisPrescription::query()->where('patient_id', $patientId)->forCurrentUnit();

        return [
            'total' => (clone $query)->count(),
            'current' => (clone $query)->current()->count(),
            'expired' => (clone $query)->expired()->count(),
            'review' => (clone $query)->requiringReview()->count(),
        ];
    }
}
