<?php

namespace App\Modules\Clinical\Http\Requests;

class UpdatePatientRiskFactorRequest extends StorePatientRiskFactorRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('patient_risk_factors.update') ?? false;
    }
}
