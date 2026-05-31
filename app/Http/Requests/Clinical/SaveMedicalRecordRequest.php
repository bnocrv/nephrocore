<?php

namespace App\Http\Requests\Clinical;

use Illuminate\Foundation\Http\FormRequest;

class SaveMedicalRecordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('clinical_records.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'chief_complaint' => ['nullable', 'string'],
            'clinical_history' => ['nullable', 'string'],
            'family_history' => ['nullable', 'string'],
            'allergies' => ['nullable', 'string'],
            'chronic_diseases' => ['nullable', 'string'],
            'current_medications' => ['nullable', 'string'],
            'observations' => ['nullable', 'string'],
        ];
    }
}
