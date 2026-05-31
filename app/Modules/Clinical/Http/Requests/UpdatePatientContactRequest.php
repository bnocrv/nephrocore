<?php

namespace App\Modules\Clinical\Http\Requests;

class UpdatePatientContactRequest extends StorePatientContactRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('patient_contacts.update') ?? false;
    }
}
