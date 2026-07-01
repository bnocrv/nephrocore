<?php

namespace App\Modules\MedicalAppointments\Http\Requests;

use App\Modules\MedicalAppointments\Enums\MedicalAppointmentBlockType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMedicalAppointmentBlockRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('medical_appointment_blocks.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'unit_id' => ['nullable', 'integer', 'exists:units,id'],
            'professional_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'professional_id' => ['nullable', 'integer', 'exists:healthcare_professionals,id'],
            'title' => ['required', 'string', 'max:255'],
            'reason' => ['nullable', 'string', 'max:255'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'block_type' => ['required', Rule::in(array_column(MedicalAppointmentBlockType::cases(), 'value'))],
            'active' => ['nullable', 'boolean'],
        ];
    }
}
