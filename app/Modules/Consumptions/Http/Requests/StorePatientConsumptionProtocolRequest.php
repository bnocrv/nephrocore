<?php

namespace App\Modules\Consumptions\Http\Requests;

use App\Modules\Consumptions\Enums\PatientConsumptionProtocolType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePatientConsumptionProtocolRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('patient_consumption_protocols.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:160'],
            'code' => ['required', 'string', 'max:80'],
            'protocol_type' => ['required', Rule::enum(PatientConsumptionProtocolType::class)],
            'active' => ['nullable', 'boolean'],
            'description' => ['nullable', 'string'],
            'items' => ['nullable', 'array'],
            'items.*.inventory_item_id' => ['required_with:items', 'exists:inventory_items,id'],
            'items.*.default_quantity' => ['required_with:items', 'numeric', 'gt:0'],
            'items.*.unit_of_measure' => ['required_with:items', 'string', 'max:40'],
            'items.*.required' => ['nullable', 'boolean'],
        ];
    }
}
