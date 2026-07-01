<?php

namespace App\Modules\Clinical\Http\Requests;

class UpdateMedicalPrescriptionRequest extends StoreMedicalPrescriptionRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('medical_prescriptions.update') ?? false;
    }
}
