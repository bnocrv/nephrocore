<?php

namespace App\Http\Requests\Base;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveHealthInsuranceProviderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('base_registries.manage') ?? false;
    }

    public function rules(): array
    {
        $id = $this->route('health_insurance_provider');
        $id = is_object($id) ? $id->id : $id;

        return [
            'name' => ['required', 'string', 'max:180'],
            'tax_id' => ['nullable', 'string', 'max:18', Rule::unique('health_insurance_providers', 'tax_id')->ignore($id)],
            'ans_code' => ['nullable', 'string', 'max:40', Rule::unique('health_insurance_providers', 'ans_code')->ignore($id)],
            'registration_code' => ['nullable', 'string', 'max:40', Rule::unique('health_insurance_providers', 'registration_code')->ignore($id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
