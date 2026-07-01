<?php

namespace App\Modules\Clinical\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ConfirmPatientDiagnosisRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('diagnoses.confirm') ?? false;
    }

    public function rules(): array
    {
        return [];
    }
}
