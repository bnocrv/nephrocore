<?php

namespace App\Modules\MedicalAppointments\Http\Requests;

class UpdateMedicalAppointmentRequest extends StoreMedicalAppointmentRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('medical_appointments.update') ?? false;
    }
}
