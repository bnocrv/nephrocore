<?php

namespace App\Modules\Clinical\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SetPrimaryPatientContactRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('patient_contacts.set_primary') ?? false;
    }

    public function rules(): array
    {
        return [];
    }
}
