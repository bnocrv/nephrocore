<?php

namespace App\Modules\Clinical\Http\Requests;

use App\Modules\Clinical\Enums\SoapNoteConfidentiality;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMedicalSoapNoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('soap_notes.create') ?? false;
    }

    public function rules(): array
    {
        return [
            'title' => ['nullable', 'string', 'max:180'],
            'confidentiality_level' => ['required', Rule::enum(SoapNoteConfidentiality::class)],
            'subjective' => ['nullable', 'string'],
            'objective' => ['nullable', 'string'],
            'assessment' => ['nullable', 'string'],
            'plan' => ['nullable', 'string'],
            'main_complaint' => ['nullable', 'string', 'max:255'],
            'current_illness_history' => ['nullable', 'string'],
            'physical_exam' => ['nullable', 'string'],
            'diagnostic_hypotheses' => ['nullable', 'string'],
            'clinical_impression' => ['nullable', 'string'],
            'conduct' => ['nullable', 'string'],
            'follow_up_plan' => ['nullable', 'string'],
            'is_important' => ['sometimes', 'boolean'],
            'requires_follow_up' => ['sometimes', 'boolean'],
            'follow_up_at' => ['nullable', 'date', 'after:now'],
            'has_critical_alert' => ['sometimes', 'boolean'],
            'critical_alert_reason' => ['nullable', 'string', 'max:255'],
        ];
    }
}
