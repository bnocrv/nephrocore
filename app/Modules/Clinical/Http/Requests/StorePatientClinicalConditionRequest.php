<?php

namespace App\Modules\Clinical\Http\Requests;

use App\Modules\Clinical\Enums\ClinicalConditionSeverity;
use App\Modules\Clinical\Enums\ClinicalConditionStatus;
use App\Modules\Clinical\Enums\ClinicalConditionType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePatientClinicalConditionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('clinical_conditions.create') ?? false;
    }

    public function rules(): array
    {
        return [
            'condition_type' => ['required', Rule::enum(ClinicalConditionType::class)],
            'name' => ['required', 'string', 'max:255'],
            'cid10_code' => ['nullable', 'string', 'max:12', 'regex:/^[A-TV-Z][0-9][0-9AB](\\.[0-9A-TV-Z]{1,4})?$/i'],
            'cid10_description' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::enum(ClinicalConditionStatus::class)],
            'severity' => ['nullable', Rule::enum(ClinicalConditionSeverity::class)],
            'is_chronic' => ['nullable', 'boolean'],
            'is_contagious' => ['nullable', 'boolean'],
            'requires_isolation' => ['nullable', 'boolean'],
            'requires_alert' => ['nullable', 'boolean'],
            'diagnosed_at' => ['nullable', 'date', 'before_or_equal:today'],
            'started_at' => ['nullable', 'date', 'before_or_equal:today'],
            'resolved_at' => ['nullable', 'date', 'after_or_equal:started_at'],
            'controlled' => ['nullable', 'boolean'],
            'under_treatment' => ['nullable', 'boolean'],
            'treatment_notes' => ['nullable', 'string', 'max:8000'],
            'restrictions' => ['nullable', 'string', 'max:8000'],
            'contraindications' => ['nullable', 'string', 'max:8000'],
            'precautions' => ['nullable', 'string', 'max:8000'],
            'clinical_notes' => ['nullable', 'string', 'max:8000'],
        ];
    }
}
