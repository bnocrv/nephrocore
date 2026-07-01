<?php

namespace App\Modules\Clinical\Http\Requests;

class UpdatePatientDiagnosisRequest extends StorePatientDiagnosisRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('diagnoses.update') ?? false;
    }
}
