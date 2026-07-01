<?php

namespace App\Modules\MedicalAppointments\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreMedicalAppointmentScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('medical_appointment_schedules.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'unit_id' => ['nullable', 'integer', 'exists:units,id'],
            'professional_user_id' => ['required', 'integer', 'exists:users,id'],
            'professional_id' => ['nullable', 'integer', 'exists:healthcare_professionals,id'],
            'name' => ['required', 'string', 'max:255'],
            'specialty' => ['nullable', 'string', 'max:255'],
            'appointment_duration_minutes' => ['nullable', 'integer', 'min:5', 'max:240'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'weekdays' => ['required', 'array'],
            'weekdays.*' => ['integer', 'between:1,7'],
            'active' => ['nullable', 'boolean'],
            'metadata' => ['nullable', 'array'],
        ];
    }
}
