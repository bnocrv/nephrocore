<?php

namespace App\Modules\Administration\Http\Requests;

use Illuminate\Validation\Rule;

class UpdateHealthcareProfessionalRequest extends StoreHealthcareProfessionalRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('healthcare_professionals.update') ?? false;
    }

    public function rules(): array
    {
        $rules = parent::rules();
        $rules['user_id'] = ['nullable', 'integer', 'exists:users,id', Rule::unique('healthcare_professionals', 'user_id')->ignore($this->route('professional'))];

        return $rules;
    }
}
