<?php

namespace App\Modules\Billing\Http\Requests;

class UpdateInsurancePlanRequest extends StoreInsurancePlanRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('insurance_plans.update') ?? false;
    }
}
