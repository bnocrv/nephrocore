<?php

namespace App\Modules\Clinical\Http\Requests;

use App\Modules\Clinical\Enums\MedicalPrescriptionType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMedicalPrescriptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('medical_prescriptions.create') ?? false;
    }

    public function rules(): array
    {
        return ['title' => ['nullable', 'string', 'max:180'], 'prescription_type' => ['required', Rule::enum(MedicalPrescriptionType::class)], 'prescribed_at' => ['nullable', 'date'], 'starts_at' => ['nullable', 'date'], 'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'], 'is_important' => ['sometimes', 'boolean'], 'general_instructions' => ['nullable', 'string'], 'clinical_notes' => ['nullable', 'string']];
    }
}
