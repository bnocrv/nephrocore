<?php

namespace App\Modules\Clinical\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RuleOutPatientDiagnosisRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('diagnoses.rule_out') ?? false;
    }

    public function rules(): array
    {
        return [];
    }
}
