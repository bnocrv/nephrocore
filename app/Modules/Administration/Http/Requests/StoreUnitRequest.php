<?php

namespace App\Modules\Administration\Http\Requests;

use App\Modules\Administration\Enums\UnitType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreUnitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('units.create') ?? false;
    }

    public function rules(): array
    {
        return [
            'organization_id' => ['required', Rule::exists('organizations', 'id')],
            'clinic_id' => ['required', Rule::exists('clinics', 'id')],
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:50', Rule::unique('units', 'code')->where('clinic_id', $this->input('clinic_id'))],
            'document' => ['required', 'string', 'max:30'],
            'cnes' => ['nullable', 'string', 'max:30'],
            'type' => ['required', Rule::in(array_map(fn (UnitType $type): string => $type->value, UnitType::cases()))],
            'timezone' => ['required', 'timezone'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address_zipcode' => ['nullable', 'string', 'max:20'],
            'address_street' => ['nullable', 'string', 'max:255'],
            'address_number' => ['nullable', 'string', 'max:30'],
            'address_complement' => ['nullable', 'string', 'max:255'],
            'address_district' => ['nullable', 'string', 'max:255'],
            'address_city' => ['nullable', 'string', 'max:255'],
            'address_state' => ['nullable', 'string', 'size:2'],
            'address_country' => ['nullable', 'string', 'max:2'],
            'active' => ['nullable', 'boolean'],
            'is_main' => ['nullable', 'boolean'],
        ];
    }
}
