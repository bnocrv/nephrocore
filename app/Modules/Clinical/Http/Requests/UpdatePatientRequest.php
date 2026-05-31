<?php

namespace App\Modules\Clinical\Http\Requests;

class UpdatePatientRequest extends StorePatientRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('patients.update') ?? false;
    }
}
