<?php

namespace App\Modules\NursingSAE\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreNursingRiskAssessmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['risk_type' => ['required', 'in:fall,pressure_injury,infection,bleeding,vascular_access,hemodynamic_instability'], 'score' => ['required', 'integer', 'min:0', 'max:100'], 'classification' => ['required', 'in:low,moderate,high,critical'], 'details_json' => ['nullable', 'array'], 'assessed_at' => ['nullable', 'date']];
    }
}
