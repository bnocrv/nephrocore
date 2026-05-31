<?php

namespace App\Modules\Clinical\Http\Requests;

use App\Modules\Clinical\Enums\BloodType;
use App\Modules\Clinical\Enums\MaritalStatus;
use App\Modules\Clinical\Enums\PatientGender;
use App\Modules\Clinical\Enums\PatientStatus;
use App\Modules\Clinical\Enums\RhFactor;
use App\Modules\Clinical\Services\PatientRegistrationService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePatientRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('patients.create') ?? false;
    }

    public function rules(): array
    {
        return [
            'unit_id' => ['nullable', 'integer', 'exists:units,id'],
            'full_name' => ['required', 'string', 'max:255'],
            'social_name' => ['nullable', 'string', 'max:255'],
            'birth_date' => ['required', 'date', 'before:today'],
            'gender' => ['required', Rule::in(array_column(PatientGender::cases(), 'value'))],
            'marital_status' => ['nullable', Rule::in(array_column(MaritalStatus::cases(), 'value'))],
            'cpf' => ['nullable', 'string', 'max:14'],
            'rg' => ['nullable', 'string', 'max:40'],
            'rg_issuer' => ['nullable', 'string', 'max:60'],
            'nationality' => ['nullable', 'string', 'max:80'],
            'birth_place' => ['nullable', 'string', 'max:120'],
            'mother_name' => ['nullable', 'string', 'max:255'],
            'father_name' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'mobile_phone' => ['nullable', 'string', 'max:30'],
            'zipcode' => ['nullable', 'string', 'max:12'],
            'street' => ['nullable', 'string', 'max:255'],
            'number' => ['nullable', 'string', 'max:30'],
            'complement' => ['nullable', 'string', 'max:255'],
            'district' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:255'],
            'state' => ['nullable', 'string', 'size:2'],
            'country' => ['nullable', 'string', 'max:80'],
            'blood_type' => ['nullable', Rule::in(array_column(BloodType::cases(), 'value'))],
            'rh_factor' => ['nullable', Rule::in(array_column(RhFactor::cases(), 'value'))],
            'weight' => ['nullable', 'numeric', 'min:0', 'max:400'],
            'height' => ['nullable', 'numeric', 'min:0', 'max:3'],
            'allergies' => ['nullable', 'string', 'max:3000'],
            'comorbidities' => ['nullable', 'string', 'max:3000'],
            'observations' => ['nullable', 'string', 'max:3000'],
            'status' => ['nullable', Rule::in(array_column(PatientStatus::cases(), 'value'))],
            'active' => ['nullable', 'boolean'],
            'lgpd_consent' => ['nullable', 'boolean'],
            'emergency_contact_name' => ['nullable', 'string', 'max:255'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:30'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            $cpf = $this->input('cpf');
            if ($cpf && ! app(PatientRegistrationService::class)->validCpf($cpf)) {
                $validator->errors()->add('cpf', 'CPF inválido.');
            }
        });
    }
}
