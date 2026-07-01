<?php

namespace App\Modules\NursingSAE\NANDA\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreNandaDiagnosisRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['nanda_diagnosis_id' => ['required', 'exists:nanda_diagnoses,id'], 'selected_indicators' => ['nullable', 'array'], 'selected_indicators.*' => ['integer', 'exists:nanda_diagnosis_indicators,id'], 'confidence_score' => ['nullable', 'numeric', 'min:0', 'max:100'], 'priority' => ['nullable', 'in:low,medium,high,critical']];
    }
}
