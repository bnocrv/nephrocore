<?php

namespace App\Modules\Billing\Http\Requests;

use App\Modules\Billing\Enums\PatientInsuranceStatus;
use App\Modules\Billing\Enums\RelationshipType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePatientInsuranceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('patient_insurances.create') ?? false;
    }

    public function rules(): array
    {
        return [
            'patient_id' => ['required', 'integer', 'exists:patients,id'],
            'insurance_provider_id' => ['required', 'integer', 'exists:insurance_providers,id'],
            'insurance_plan_id' => ['nullable', 'integer', 'exists:insurance_plans,id'],
            'unit_id' => ['nullable', 'integer', 'exists:units,id'],
            'membership_number' => ['required', 'string', 'max:120'],
            'card_number' => ['nullable', 'string', 'max:120'],
            'authorization_code' => ['nullable', 'string', 'max:120'],
            'holder_name' => ['nullable', 'string', 'max:255'],
            'holder_document' => ['nullable', 'string', 'max:40'],
            'relationship_type' => ['nullable', Rule::in(array_column(RelationshipType::cases(), 'value'))],
            'valid_from' => ['nullable', 'date'],
            'valid_until' => ['nullable', 'date', 'after_or_equal:valid_from'],
            'status' => ['required', Rule::in(array_column(PatientInsuranceStatus::cases(), 'value'))],
            'is_primary' => ['nullable', 'boolean'],
            'active' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:3000'],
        ];
    }
}
