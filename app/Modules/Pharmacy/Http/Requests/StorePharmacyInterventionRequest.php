<?php

namespace App\Modules\Pharmacy\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePharmacyInterventionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('pharmacy_interventions.create') ?? false;
    }

    public function rules(): array
    {
        return ['intervention_type' => ['required', Rule::in(['allergy', 'interaction', 'dosage', 'duplication', 'contraindication', 'adjustment', 'stock_unavailable', 'clarification', 'other'])], 'severity' => ['required', Rule::in(['low', 'moderate', 'high', 'critical'])], 'title' => ['required', 'string', 'max:180'], 'description' => ['nullable', 'string'], 'recommendation' => ['nullable', 'string']];
    }
}
