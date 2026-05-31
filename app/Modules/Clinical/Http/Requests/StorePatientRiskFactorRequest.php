<?php

namespace App\Modules\Clinical\Http\Requests;

use App\Modules\Clinical\Enums\RiskFactorType;
use App\Modules\Clinical\Enums\RiskSeverity;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePatientRiskFactorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('patient_risk_factors.create') ?? false;
    }

    public function rules(): array
    {
        return [
            'risk_factor_type' => ['required', Rule::enum(RiskFactorType::class)],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'severity' => ['nullable', Rule::enum(RiskSeverity::class)],
            'active' => ['nullable', 'boolean'],
            'identified_at' => ['nullable', 'date', 'before_or_equal:today'],
            'resolved_at' => ['nullable', 'date', 'after_or_equal:identified_at'],
            'recommendations' => ['nullable', 'string', 'max:8000'],
            'notes' => ['nullable', 'string', 'max:8000'],
        ];
    }
}
