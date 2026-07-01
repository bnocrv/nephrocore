<?php

namespace App\Modules\Administration\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreClinicRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('clinics.create') ?? false;
    }

    public function rules(): array
    {
        return [
            'organization_id' => ['required', Rule::exists('organizations', 'id')],
            'legal_name' => ['required', 'string', 'max:255'],
            'trade_name' => ['required', 'string', 'max:255'],
            'document' => ['required', 'string', 'max:30'],
            'cnes' => ['nullable', 'string', 'max:30'],
            'state_registration' => ['nullable', 'string', 'max:50'],
            'municipal_registration' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'active' => ['nullable', 'boolean'],
        ];
    }
}
