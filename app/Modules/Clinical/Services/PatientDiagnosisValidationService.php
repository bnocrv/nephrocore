<?php

namespace App\Modules\Clinical\Services;

use App\Modules\Clinical\Enums\DiagnosisStatus;
use App\Modules\Clinical\Enums\DiagnosticCodeSystem;
use App\Modules\Clinical\Models\DiagnosticCodeReference;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Clinical\Models\PatientDiagnosis;
use Illuminate\Validation\ValidationException;

class PatientDiagnosisValidationService
{
    public function normalize(Patient $patient, array $data, ?PatientDiagnosis $ignore = null): array
    {
        if (($data['is_primary'] ?? false) && in_array($data['status'] ?? null, [DiagnosisStatus::RuledOut->value, DiagnosisStatus::Resolved->value, DiagnosisStatus::Inactive->value], true)) {
            throw ValidationException::withMessages(['is_primary' => 'Diagnóstico descartado, resolvido ou inativo não pode ser principal.']);
        }

        if (($data['is_primary'] ?? false)) {
            $this->ensureSinglePrimary($patient, $ignore);
        }

        if (($data['severity'] ?? null) === 'critical') {
            $data['requires_alert'] = true;
        }

        if (! empty($data['diagnostic_code_reference_id'])) {
            $reference = DiagnosticCodeReference::query()->active()->findOrFail($data['diagnostic_code_reference_id']);
            $data['code_system'] = $reference->code_system;
            $data['code'] = $reference->code;
            $data['diagnosis_name'] = $data['diagnosis_name'] ?? $reference->short_description;
            $data['diagnosis_description'] = $data['diagnosis_description'] ?? $reference->full_description;
        }

        if (! empty($data['code_system']) && ! DiagnosticCodeSystem::tryFrom((string) $data['code_system'])) {
            throw ValidationException::withMessages(['code_system' => 'Sistema diagnóstico inválido.']);
        }

        return $data;
    }

    public function ensureSinglePrimary(Patient $patient, ?PatientDiagnosis $ignore = null): void
    {
        $exists = $patient->diagnoses()
            ->active()
            ->where('is_primary', true)
            ->when($ignore, fn ($query) => $query->whereKeyNot($ignore->id))
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages(['is_primary' => 'Já existe diagnóstico principal ativo para este paciente.']);
        }
    }
}
