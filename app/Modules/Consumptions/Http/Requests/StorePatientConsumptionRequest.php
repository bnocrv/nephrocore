<?php

namespace App\Modules\Consumptions\Http\Requests;

use App\Modules\Consumptions\Enums\PatientConsumptionContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePatientConsumptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('patient_consumptions.create') ?? false;
    }

    public function rules(): array
    {
        return [
            'patient_id' => ['required', 'exists:patients,id'],
            'medical_record_id' => ['nullable', 'exists:electronic_medical_records,id'],
            'hemodialysis_session_id' => ['nullable', 'exists:hemodialysis_sessions,id'],
            'prescription_id' => ['nullable', 'exists:medical_prescriptions,id'],
            'procedure_type' => ['nullable', 'string', 'max:120'],
            'consumption_context' => ['required', Rule::enum(PatientConsumptionContext::class)],
            'occurred_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
            'items' => ['nullable', 'array'],
            'items.*.inventory_item_id' => ['required_with:items', 'exists:inventory_items,id'],
            'items.*.batch_id' => ['nullable', 'exists:inventory_batches,id'],
            'items.*.prescription_item_id' => ['nullable', 'exists:medical_prescription_items,id'],
            'items.*.quantity' => ['required_with:items', 'numeric', 'gt:0'],
            'items.*.unit_of_measure' => ['nullable', 'string', 'max:40'],
            'items.*.item_type' => ['nullable', 'string', 'max:60'],
            'items.*.consumption_type' => ['nullable', 'string', 'max:60'],
            'items.*.reason' => ['nullable', 'string'],
        ];
    }
}
