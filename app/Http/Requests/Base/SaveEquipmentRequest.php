<?php

namespace App\Http\Requests\Base;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveEquipmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('base_registries.manage') ?? false;
    }

    public function rules(): array
    {
        $id = $this->route('equipment');
        $id = is_object($id) ? $id->id : $id;

        return [
            'unit_id' => ['required', 'exists:units,id'],
            'room_id' => ['nullable', 'exists:rooms,id'],
            'name' => ['required', 'string', 'max:180'],
            'serial_number' => ['nullable', 'string', 'max:120', Rule::unique('equipment', 'serial_number')->ignore($id)],
            'manufacturer' => ['nullable', 'string', 'max:120'],
            'model' => ['nullable', 'string', 'max:120'],
            'type' => ['required', 'string', 'max:80'],
            'status' => ['required', 'string', 'max:80'],
            'next_maintenance_at' => ['nullable', 'date'],
        ];
    }
}
