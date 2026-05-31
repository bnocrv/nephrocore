<?php

namespace App\Http\Requests\Base;

use Illuminate\Foundation\Http\FormRequest;

class SaveRoomRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('base_registries.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'unit_id' => ['required', 'exists:units,id'],
            'name' => ['required', 'string', 'max:120'],
            'capacity' => ['required', 'integer', 'min:1', 'max:999'],
            'type' => ['required', 'string', 'max:80'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
