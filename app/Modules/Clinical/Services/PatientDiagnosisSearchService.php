<?php

namespace App\Modules\Clinical\Services;

use App\Modules\Clinical\Models\Patient;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class PatientDiagnosisSearchService
{
    public function search(Patient $patient, array $filters = []): LengthAwarePaginator
    {
        return $patient->diagnoses()
            ->with(['createdBy', 'diagnosticCodeReference'])
            ->search($filters['search'] ?? null)
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->when($filters['diagnosis_type'] ?? null, fn ($query, string $type) => $query->where('diagnosis_type', $type))
            ->when($filters['severity'] ?? null, fn ($query, string $severity) => $query->where('severity', $severity))
            ->when($filters['chronicity'] ?? null, fn ($query, string $chronicity) => $query->where('chronicity', $chronicity))
            ->when($filters['code_system'] ?? null, fn ($query, string $system) => $query->where('code_system', $system))
            ->when(($filters['nephrology'] ?? false), fn ($query) => $query->where('is_main_nephrology_diagnosis', true))
            ->latest()
            ->paginate(12)
            ->withQueryString();
    }
}
