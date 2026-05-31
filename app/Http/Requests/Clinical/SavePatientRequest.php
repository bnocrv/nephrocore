<?php

namespace App\Http\Requests\Clinical;

use App\Enums\PatientTreatmentPhase;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SavePatientRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->isMethod('post')
            ? ($this->user()?->hasPermission('patients.create') ?? false)
            : ($this->user()?->hasPermission('patients.update') ?? false);
    }

    public function rules(): array
    {
        $id = $this->route('patient');
        $id = is_object($id) ? $id->id : $id;

        return [
            'medical_record_number' => ['required', 'string', 'max:60', Rule::unique('patients', 'medical_record_number')->ignore($id)],
            'full_name' => ['required', 'string', 'max:180'],
            'social_name' => ['nullable', 'string', 'max:180'],
            'cpf' => ['nullable', 'string', 'max:14', Rule::unique('patients', 'cpf')->ignore($id)],
            'sus_card' => ['nullable', 'string', 'max:30'],
            'birth_date' => ['nullable', 'date', 'before:today'],
            'gender' => ['nullable', 'string', 'max:30'],
            'marital_status' => ['nullable', 'string', 'max:40'],
            'blood_type' => ['nullable', 'string', 'max:5'],
            'phone' => ['nullable', 'string', 'max:30'],
            'secondary_phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'mother_name' => ['nullable', 'string', 'max:180'],
            'father_name' => ['nullable', 'string', 'max:180'],
            'emergency_contact' => ['nullable', 'string', 'max:180'],
            'emergency_phone' => ['nullable', 'string', 'max:30'],
            'zip_code' => ['nullable', 'string', 'max:12'],
            'address' => ['nullable', 'string', 'max:255'],
            'number' => ['nullable', 'string', 'max:30'],
            'district' => ['nullable', 'string', 'max:120'],
            'city' => ['nullable', 'string', 'max:120'],
            'state' => ['nullable', 'string', 'size:2'],
            'complement' => ['nullable', 'string', 'max:180'],
            'photo' => ['nullable', 'image', 'max:2048'],
            'health_insurance_id' => ['nullable', 'exists:health_insurance_providers,id'],
            'status' => ['required', Rule::in(['active', 'inactive', 'discharged', 'deceased'])],
            'treatment_phase' => ['required', Rule::enum(PatientTreatmentPhase::class)],
            'admission_date' => ['nullable', 'date'],
            'discharge_date' => ['nullable', 'date', 'after_or_equal:admission_date'],
            'death_date' => ['nullable', 'date', 'before_or_equal:today'],
            'observations' => ['nullable', 'string'],
        ];
    }
}
