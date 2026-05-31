<?php

namespace App\Http\Requests\Base;

use Illuminate\Foundation\Http\FormRequest;

class SaveMedicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('base_registries.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:180'],
            'active_ingredient' => ['nullable', 'string', 'max:180'],
            'presentation' => ['nullable', 'string', 'max:180'],
            'unit_of_measure' => ['required', 'string', 'max:40'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
