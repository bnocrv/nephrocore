<?php

namespace App\Modules\Clinical\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SetPrimaryPatientDiagnosisRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('diagnoses.set_primary') ?? false;
    }

    public function rules(): array
    {
        return [];
    }
}
