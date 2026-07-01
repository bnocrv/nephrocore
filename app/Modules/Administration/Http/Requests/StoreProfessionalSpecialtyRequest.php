<?php

namespace App\Modules\Administration\Http\Requests;

use App\Modules\Administration\Enums\ProfessionalSpecialtyType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProfessionalSpecialtyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('healthcare_professionals.manage_specialties') ?? false;
    }

    public function rules(): array
    {
        return ['name' => ['required', 'string', 'max:255'], 'code' => ['nullable', 'string', 'max:80'], 'specialty_type' => ['required', Rule::enum(ProfessionalSpecialtyType::class)], 'recognized' => ['nullable', 'boolean'], 'active' => ['nullable', 'boolean']];
    }
}
