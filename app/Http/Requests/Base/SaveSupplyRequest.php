<?php

namespace App\Http\Requests\Base;

use Illuminate\Foundation\Http\FormRequest;

class SaveSupplyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('base_registries.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:180'],
            'category' => ['nullable', 'string', 'max:120'],
            'unit_of_measure' => ['required', 'string', 'max:40'],
            'minimum_stock' => ['required', 'numeric', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
