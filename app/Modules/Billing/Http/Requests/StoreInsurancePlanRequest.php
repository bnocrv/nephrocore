<?php

namespace App\Modules\Billing\Http\Requests;

use App\Modules\Billing\Enums\AccommodationType;
use App\Modules\Billing\Enums\CoverageType;
use App\Modules\Billing\Enums\InsurancePlanCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreInsurancePlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('insurance_plans.create') ?? false;
    }

    public function rules(): array
    {
        return [
            'insurance_provider_id' => ['required', 'integer', 'exists:insurance_providers,id'],
            'unit_id' => ['nullable', 'integer', 'exists:units,id'],
            'code' => ['nullable', 'string', 'max:60'],
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', Rule::in(array_column(InsurancePlanCategory::cases(), 'value'))],
            'coverage_type' => ['required', Rule::in(array_column(CoverageType::cases(), 'value'))],
            'accommodation_type' => ['nullable', Rule::in(array_column(AccommodationType::cases(), 'value'))],
            'requires_authorization' => ['nullable', 'boolean'],
            'requires_referral' => ['nullable', 'boolean'],
            'emergency_coverage' => ['nullable', 'boolean'],
            'dialysis_coverage' => ['nullable', 'boolean'],
            'active' => ['nullable', 'boolean'],
        ];
    }
}
