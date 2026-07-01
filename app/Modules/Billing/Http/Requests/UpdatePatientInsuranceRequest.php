<?php

namespace App\Modules\Billing\Http\Requests;

class UpdatePatientInsuranceRequest extends StorePatientInsuranceRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('patient_insurances.update') ?? false;
    }
}
