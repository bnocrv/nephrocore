<?php

namespace App\Modules\Clinical\Http\Requests;

class UpdatePatientClinicalConditionRequest extends StorePatientClinicalConditionRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('clinical_conditions.update') ?? false;
    }
}
