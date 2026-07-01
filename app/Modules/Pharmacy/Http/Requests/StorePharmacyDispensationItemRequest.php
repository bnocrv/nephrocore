<?php

namespace App\Modules\Pharmacy\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePharmacyDispensationItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('pharmacy_dispensations.separate') ?? false;
    }

    public function rules(): array
    {
        return ['inventory_item_id' => ['required', 'exists:inventory_items,id'], 'batch_id' => ['nullable', 'exists:inventory_batches,id'], 'prescribed_item_id' => ['nullable', 'exists:medical_prescription_items,id'], 'quantity' => ['required', 'numeric', 'min:0.001'], 'unit_of_measure' => ['nullable', 'string', 'max:40'], 'notes' => ['nullable', 'string']];
    }
}
