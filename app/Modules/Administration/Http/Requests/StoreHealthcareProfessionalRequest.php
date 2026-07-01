<?php

namespace App\Modules\Administration\Http\Requests;

use App\Modules\Administration\Enums\HealthcareProfessionalStatus;
use App\Modules\Administration\Enums\HealthcareProfessionalType;
use App\Modules\Administration\Enums\ProfessionalCouncil;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreHealthcareProfessionalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('healthcare_professionals.create') ?? false;
    }

    public function rules(): array
    {
        return ['user_id' => ['nullable', 'integer', 'exists:users,id', 'unique:healthcare_professionals,user_id'], 'full_name' => ['required', 'string', 'max:255'], 'social_name' => ['nullable', 'string', 'max:255'], 'document' => ['nullable', 'string', 'max:30'], 'birth_date' => ['nullable', 'date'], 'email' => ['nullable', 'email', 'max:255'], 'phone' => ['nullable', 'string', 'max:30'], 'mobile_phone' => ['nullable', 'string', 'max:30'], 'professional_type' => ['required', Rule::enum(HealthcareProfessionalType::class)], 'professional_status' => ['required', Rule::enum(HealthcareProfessionalStatus::class)], 'primary_council' => ['nullable', Rule::enum(ProfessionalCouncil::class)], 'council_number' => ['nullable', 'string', 'max:80'], 'council_state' => ['nullable', 'string', 'size:2'], 'cbo_code' => ['nullable', 'string', 'max:30'], 'main_specialty' => ['nullable', 'string', 'max:255'], 'hire_date' => ['nullable', 'date'], 'termination_date' => ['nullable', 'date', 'after_or_equal:hire_date'], 'notes' => ['nullable', 'string'], 'active' => ['nullable', 'boolean']];
    }
}
