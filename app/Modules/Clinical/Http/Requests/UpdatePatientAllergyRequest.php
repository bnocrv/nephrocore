<?php

namespace App\Modules\Clinical\Http\Requests;

class UpdatePatientAllergyRequest extends StorePatientAllergyRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('patient_allergies.update') ?? false;
    }
}
