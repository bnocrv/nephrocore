<?php

namespace App\Modules\Pharmacy\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePharmacyDispensationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('pharmacy_dispensations.create') ?? false;
    }

    public function rules(): array
    {
        return ['patient_id' => ['required', 'exists:patients,id'], 'prescription_id' => ['nullable', 'exists:medical_prescriptions,id'], 'hemodialysis_session_id' => ['nullable', 'exists:hemodialysis_sessions,id'], 'dispensation_type' => ['required', Rule::in(['prescription', 'hemodialysis_session', 'emergency', 'replacement', 'discharge'])], 'notes' => ['nullable', 'string'], 'items' => ['required', 'array', 'min:1'], 'items.*.inventory_item_id' => ['required', 'exists:inventory_items,id'], 'items.*.batch_id' => ['nullable', 'exists:inventory_batches,id'], 'items.*.prescribed_item_id' => ['nullable', 'exists:medical_prescription_items,id'], 'items.*.quantity' => ['required', 'numeric', 'min:0.001'], 'items.*.unit_of_measure' => ['nullable', 'string', 'max:40']];
    }
}
