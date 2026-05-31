<?php

namespace App\Modules\Consumptions\Http\Requests;

use App\Modules\Consumptions\Enums\PatientConsumptionContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePatientConsumptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('patient_consumptions.update') ?? false;
    }

    public function rules(): array
    {
        return [
            'medical_record_id' => ['nullable', 'exists:electronic_medical_records,id'],
            'hemodialysis_session_id' => ['nullable', 'exists:hemodialysis_sessions,id'],
            'prescription_id' => ['nullable', 'exists:medical_prescriptions,id'],
            'procedure_type' => ['nullable', 'string', 'max:120'],
            'consumption_context' => ['sometimes', Rule::enum(PatientConsumptionContext::class)],
            'occurred_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
