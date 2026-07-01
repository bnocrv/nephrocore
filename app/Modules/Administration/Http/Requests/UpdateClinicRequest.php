<?php

namespace App\Modules\Administration\Http\Requests;

class UpdateClinicRequest extends StoreClinicRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('clinics.update') ?? false;
    }
}
