<?php

namespace App\Modules\Administration\Http\Requests;

class UpdateOrganizationRequest extends StoreOrganizationRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('organizations.update') ?? false;
    }
}
