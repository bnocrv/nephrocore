<?php

namespace App\Modules\NursingSAE\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SaveNursingHistoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['main_complaint' => ['required', 'string', 'max:4000'], 'clinical_history' => ['required', 'string', 'max:8000'], 'allergies' => ['nullable', 'string', 'max:4000'], 'vascular_access_notes' => ['nullable', 'string', 'max:4000'], 'functional_status' => ['nullable', 'string', 'max:4000'], 'nutrition_notes' => ['nullable', 'string', 'max:4000'], 'psychosocial_notes' => ['nullable', 'string', 'max:4000'], 'risk_notes' => ['nullable', 'string', 'max:4000'], 'collected_at' => ['nullable', 'date']];
    }
}
