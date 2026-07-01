<?php

namespace App\Modules\Purchases\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePurchaseOrderItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('purchase_orders.update') ?? false;
    }

    public function rules(): array
    {
        return [
            'item_id' => ['required', 'exists:inventory_items,id'],
            'requested_quantity' => ['required', 'numeric', 'min:0.001'],
            'unit_price' => ['required', 'numeric', 'min:0'],
            'needed_by' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
