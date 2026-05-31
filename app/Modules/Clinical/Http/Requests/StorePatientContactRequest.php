<?php

namespace App\Modules\Clinical\Http\Requests;

use App\Modules\Clinical\Enums\PatientContactRelationshipType;
use App\Modules\Clinical\Enums\PatientContactType;
use App\Modules\Clinical\Enums\PreferredContactMethod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePatientContactRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('patient_contacts.create') ?? false;
    }

    public function rules(): array
    {
        return [
            'full_name' => ['required', 'string', 'max:255'],
            'preferred_name' => ['nullable', 'string', 'max:160'],
            'relationship_type' => ['required', Rule::enum(PatientContactRelationshipType::class)],
            'contact_type' => ['required', Rule::enum(PatientContactType::class)],
            'document' => ['nullable', 'string', 'max:30'],
            'birth_date' => ['nullable', 'date', 'before_or_equal:today'],
            'gender' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'mobile_phone' => ['nullable', 'string', 'max:30'],
            'whatsapp_phone' => ['nullable', 'string', 'max:30'],
            'zipcode' => ['nullable', 'string', 'max:20'],
            'street' => ['nullable', 'string', 'max:255'],
            'number' => ['nullable', 'string', 'max:30'],
            'complement' => ['nullable', 'string', 'max:120'],
            'district' => ['nullable', 'string', 'max:120'],
            'city' => ['nullable', 'string', 'max:120'],
            'state' => ['nullable', 'string', 'size:2'],
            'country' => ['nullable', 'string', 'max:120'],
            'is_primary' => ['nullable', 'boolean'],
            'is_emergency_contact' => ['nullable', 'boolean'],
            'is_legal_responsible' => ['nullable', 'boolean'],
            'is_financial_responsible' => ['nullable', 'boolean'],
            'is_caregiver' => ['nullable', 'boolean'],
            'is_authorized_companion' => ['nullable', 'boolean'],
            'can_receive_clinical_info' => ['nullable', 'boolean'],
            'can_receive_financial_info' => ['nullable', 'boolean'],
            'can_pickup_documents' => ['nullable', 'boolean'],
            'can_authorize_procedures' => ['nullable', 'boolean'],
            'contact_allowed' => ['nullable', 'boolean'],
            'preferred_contact_method' => ['nullable', Rule::enum(PreferredContactMethod::class)],
            'best_contact_time' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'sensitive_notes' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
