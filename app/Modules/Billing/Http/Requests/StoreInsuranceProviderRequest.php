<?php

namespace App\Modules\Billing\Http\Requests;

use App\Modules\Billing\Enums\InsuranceProviderType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreInsuranceProviderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('insurance_providers.create') ?? false;
    }

    public function rules(): array
    {
        return [
            'unit_id' => ['nullable', 'integer', 'exists:units,id'],
            'code' => ['nullable', 'string', 'max:60'],
            'legal_name' => ['required', 'string', 'max:255'],
            'trade_name' => ['nullable', 'string', 'max:255'],
            'document' => ['nullable', 'string', 'max:30'],
            'ans_code' => ['nullable', 'string', 'max:40'],
            'type' => ['required', Rule::in(array_column(InsuranceProviderType::cases(), 'value'))],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'website' => ['nullable', 'url', 'max:255'],
            'zipcode' => ['nullable', 'string', 'max:12'],
            'street' => ['nullable', 'string', 'max:255'],
            'number' => ['nullable', 'string', 'max:30'],
            'complement' => ['nullable', 'string', 'max:255'],
            'district' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:255'],
            'state' => ['nullable', 'string', 'size:2'],
            'country' => ['nullable', 'string', 'max:80'],
            'supports_authorization' => ['nullable', 'boolean'],
            'supports_tiss' => ['nullable', 'boolean'],
            'requires_guide' => ['nullable', 'boolean'],
            'active' => ['nullable', 'boolean'],
        ];
    }
}
