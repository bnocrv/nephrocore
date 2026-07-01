<?php

namespace App\Modules\Clinical\Http\Requests;

use App\Modules\Clinical\Enums\DiagnosisChronicity;
use App\Modules\Clinical\Enums\DiagnosisSeverity;
use App\Modules\Clinical\Enums\DiagnosisStatus;
use App\Modules\Clinical\Enums\DiagnosisType;
use App\Modules\Clinical\Enums\DiagnosticCodeSystem;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePatientDiagnosisRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('diagnoses.create') ?? false;
    }

    public function rules(): array
    {
        return [
            'diagnostic_code_reference_id' => ['nullable', 'exists:diagnostic_code_references,id'],
            'soap_note_id' => ['nullable', 'exists:medical_soap_notes,id'],
            'clinical_condition_id' => ['nullable', 'exists:patient_clinical_conditions,id'],
            'code_system' => ['nullable', Rule::enum(DiagnosticCodeSystem::class)],
            'code' => ['nullable', 'string', 'max:30'],
            'diagnosis_name' => ['required_without:diagnostic_code_reference_id', 'string', 'max:255'],
            'diagnosis_description' => ['nullable', 'string'],
            'diagnosis_type' => ['required', Rule::enum(DiagnosisType::class)],
            'status' => ['required', Rule::enum(DiagnosisStatus::class)],
            'severity' => ['nullable', Rule::enum(DiagnosisSeverity::class)],
            'chronicity' => ['nullable', Rule::enum(DiagnosisChronicity::class)],
            'is_primary' => ['sometimes', 'boolean'],
            'is_main_nephrology_diagnosis' => ['sometimes', 'boolean'],
            'requires_follow_up' => ['sometimes', 'boolean'],
            'follow_up_at' => ['nullable', 'date', 'after:now'],
            'requires_alert' => ['sometimes', 'boolean'],
            'diagnosed_at' => ['nullable', 'date'],
            'evidence' => ['nullable', 'string'],
            'clinical_notes' => ['nullable', 'string'],
            'treatment_direction' => ['nullable', 'string'],
        ];
    }
}
