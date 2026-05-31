<?php

namespace App\Modules\Clinical\Services;

use App\Modules\Clinical\Models\Patient;

class PatientDiagnosisClinicalSummaryService
{
    public function summary(Patient $patient): array
    {
        $active = $patient->diagnoses()->active()->latest()->get();

        return [
            'primary' => $active->firstWhere('is_primary', true),
            'nephrology' => $active->where('is_main_nephrology_diagnosis', true)->values(),
            'active' => $active,
            'hypotheses' => $active->where('diagnosis_type', 'hypothesis')->values(),
            'alerts' => $active->where('requires_alert', true)->values(),
        ];
    }
}
