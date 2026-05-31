<?php

namespace App\Modules\Consumptions\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePatientConsumptionItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('patient_consumptions.create') ?? false;
    }

    public function rules(): array
    {
        return [
            'inventory_item_id' => ['required', 'exists:inventory_items,id'],
            'batch_id' => ['nullable', 'exists:inventory_batches,id'],
            'prescription_item_id' => ['nullable', 'exists:medical_prescription_items,id'],
            'quantity' => ['required', 'numeric', 'gt:0'],
            'unit_of_measure' => ['nullable', 'string', 'max:40'],
            'item_type' => ['nullable', 'string', 'max:60'],
            'consumption_type' => ['nullable', 'string', 'max:60'],
            'reason' => ['nullable', 'string'],
        ];
    }
}
