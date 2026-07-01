<?php

namespace App\Modules\Clinical\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ResolvePatientDiagnosisRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('diagnoses.resolve') ?? false;
    }

    public function rules(): array
    {
        return [];
    }
}
