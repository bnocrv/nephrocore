<?php

namespace App\Modules\Billing\Http\Requests;

class UpdateInsuranceProviderRequest extends StoreInsuranceProviderRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('insurance_providers.update') ?? false;
    }
}
