<?php

namespace App\Modules\Clinical\Services;

use App\Modules\Clinical\Models\Patient;
use App\Modules\Clinical\Models\PatientContact;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class PatientContactSearchService
{
    public function search(Patient $patient, array $filters = []): LengthAwarePaginator
    {
        return PatientContact::query()
            ->where('patient_id', $patient->id)
            ->forCurrentUnit()
            ->search($filters['search'] ?? null)
            ->when($filters['contact_type'] ?? null, fn ($query, string $type) => $query->where('contact_type', $type))
            ->when($filters['relationship_type'] ?? null, fn ($query, string $type) => $query->where('relationship_type', $type))
            ->when(($filters['status'] ?? null) === 'active', fn ($query) => $query->active())
            ->when(($filters['status'] ?? null) === 'inactive', fn ($query) => $query->inactive())
            ->when($filters['responsibility'] ?? null, fn ($query, string $field) => $query->where($field, true))
            ->when($filters['authorization'] ?? null, fn ($query, string $field) => $query->where($field, true))
            ->orderByDesc('is_primary')
            ->orderByDesc('is_emergency_contact')
            ->orderBy('full_name')
            ->paginate(12)
            ->withQueryString();
    }

    public function metrics(Patient $patient): array
    {
        $base = PatientContact::query()->where('patient_id', $patient->id);

        return [
            'total' => (clone $base)->count(),
            'active' => (clone $base)->active()->count(),
            'emergency' => (clone $base)->emergency()->count(),
            'legal' => (clone $base)->legalResponsible()->count(),
            'financial' => (clone $base)->financialResponsible()->count(),
            'caregivers' => (clone $base)->caregivers()->count(),
        ];
    }
}
