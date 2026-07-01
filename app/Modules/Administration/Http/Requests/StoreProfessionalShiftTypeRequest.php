<?php

namespace App\Modules\Administration\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreProfessionalShiftTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('professional_shift_types.manage') ?? false;
    }

    public function rules(): array
    {
        return ['unit_id' => ['nullable', 'integer', 'exists:units,id'], 'name' => ['required', 'string', 'max:255'], 'code' => ['required', 'string', 'max:80'], 'starts_at' => ['required', 'date_format:H:i'], 'ends_at' => ['required', 'date_format:H:i'], 'duration_minutes' => ['required', 'integer', 'min:30', 'max:1440'], 'professional_type' => ['nullable', 'string', 'max:80'], 'active' => ['nullable', 'boolean']];
    }
}
