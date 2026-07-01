<?php

namespace App\Modules\Clinical\Http\Requests;

use App\Modules\Clinical\Enums\ExamRequestPriority;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreExamRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('exam_requests.create') ?? false;
    }

    public function rules(): array
    {
        return ['priority' => ['required', Rule::enum(ExamRequestPriority::class)], 'diagnosis_id' => ['nullable', 'exists:patient_diagnoses,id'], 'soap_note_id' => ['nullable', 'exists:medical_soap_notes,id'], 'episode_id' => ['nullable', 'exists:medical_record_episodes,id'], 'clinical_indication' => ['nullable', 'string'], 'justification' => ['nullable', 'string'], 'notes' => ['nullable', 'string'], 'collection_expected_at' => ['nullable', 'date', 'after_or_equal:today']];
    }
}
