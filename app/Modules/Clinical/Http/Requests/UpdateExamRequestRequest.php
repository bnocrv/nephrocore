<?php

namespace App\Modules\Clinical\Http\Requests;

use App\Modules\Clinical\Enums\ExamRequestPriority;
use App\Modules\Clinical\Enums\ExamRequestStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateExamRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('exam_requests.update') ?? false;
    }

    public function rules(): array
    {
        return ['status' => ['sometimes', Rule::enum(ExamRequestStatus::class)], 'priority' => ['required', Rule::enum(ExamRequestPriority::class)], 'diagnosis_id' => ['nullable', 'exists:patient_diagnoses,id'], 'soap_note_id' => ['nullable', 'exists:medical_soap_notes,id'], 'episode_id' => ['nullable', 'exists:medical_record_episodes,id'], 'clinical_indication' => ['nullable', 'string'], 'justification' => ['nullable', 'string'], 'notes' => ['nullable', 'string'], 'collection_expected_at' => ['nullable', 'date']];
    }
}
