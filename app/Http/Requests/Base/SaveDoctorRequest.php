<?php

namespace App\Http\Requests\Base;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveDoctorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('base_registries.manage') ?? false;
    }

    public function rules(): array
    {
        $id = $this->route('doctor');
        $id = is_object($id) ? $id->id : $id;

        return [
            'name' => ['required', 'string', 'max:180'],
            'crm' => ['required', 'string', 'max:30', Rule::unique('doctors', 'crm')->ignore($id)],
            'crm_state' => ['required', 'string', 'size:2'],
            'specialty' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
