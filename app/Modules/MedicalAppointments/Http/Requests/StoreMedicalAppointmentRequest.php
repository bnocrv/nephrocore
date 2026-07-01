<?php

namespace App\Modules\MedicalAppointments\Http\Requests;

use App\Modules\MedicalAppointments\Enums\MedicalAppointmentPriority;
use App\Modules\MedicalAppointments\Enums\MedicalAppointmentType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMedicalAppointmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('medical_appointments.create') ?? false;
    }

    public function rules(): array
    {
        return [
            'unit_id' => ['nullable', 'integer', 'exists:units,id'],
            'patient_id' => ['required', 'integer', 'exists:patients,id'],
            'professional_user_id' => ['required', 'integer', 'exists:users,id'],
            'professional_id' => ['nullable', 'integer', 'exists:healthcare_professionals,id'],
            'appointment_type' => ['required', Rule::in(array_column(MedicalAppointmentType::cases(), 'value'))],
            'priority' => ['required', Rule::in(array_column(MedicalAppointmentPriority::cases(), 'value'))],
            'scheduled_at' => ['required', 'date'],
            'scheduled_end_at' => ['nullable', 'date', 'after:scheduled_at'],
            'duration_minutes' => ['nullable', 'integer', 'min:5', 'max:240'],
            'reason' => ['nullable', 'string', 'max:255'],
            'clinical_indication' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
            'metadata' => ['nullable', 'array'],
        ];
    }
}
