<?php

namespace App\Modules\Clinical\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreatePatientPortalAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('patient_portal.create_account') ?? false;
    }

    public function rules(): array
    {
        return ['email' => ['required', 'email', 'max:255'], 'active' => ['nullable', 'boolean']];
    }
}
