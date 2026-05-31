<?php

namespace App\Modules\Clinical\Services;

use App\Modules\Clinical\Models\MedicalPrescription;
use App\Modules\Clinical\Models\Patient;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class PrescriptionSearchService
{
    public function paginate(Patient $patient, array $filters, int $perPage = 12): LengthAwarePaginator
    {
        return MedicalPrescription::query()->with(['createdBy', 'finalizedBy', 'items'])->where('patient_id', $patient->id)->where('unit_id', $patient->unit_id)
            ->when($filters['search'] ?? null, fn ($q, string $s) => $q->where(fn ($q) => $q->where('title', 'like', "%{$s}%")->orWhere('prescription_number', 'like', "%{$s}%")->orWhereHas('items', fn ($q) => $q->where('medication_name', 'like', "%{$s}%"))))
            ->when($filters['status'] ?? null, fn ($q, string $s) => $q->where('status', $s))
            ->when($filters['prescription_type'] ?? null, fn ($q, string $t) => $q->where('prescription_type', $t))
            ->when($filters['alerts'] ?? null, fn ($q) => $q->where('has_alert', true))
            ->when($filters['doctor_id'] ?? null, fn ($q, int|string $id) => $q->where('created_by', $id))
            ->when($filters['from'] ?? null, fn ($q, string $from) => $q->whereDate('prescribed_at', '>=', $from))
            ->when($filters['to'] ?? null, fn ($q, string $to) => $q->whereDate('prescribed_at', '<=', $to))
            ->latestFirst()->paginate($perPage)->withQueryString();
    }
}
