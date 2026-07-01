<?php

namespace App\Modules\Purchases\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePurchaseOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('purchase_orders.create') ?? false;
    }

    public function rules(): array
    {
        return [
            'supplier_id' => ['required', 'exists:inventory_suppliers,id'],
            'priority' => ['required', Rule::in(['routine', 'priority', 'urgent', 'emergency'])],
            'purchase_type' => ['required', Rule::in(['stock_replenishment', 'medication', 'dialysis_supply', 'equipment_part', 'emergency_purchase', 'contract'])],
            'requested_delivery_date' => ['nullable', 'date'],
            'expected_delivery_date' => ['nullable', 'date'],
            'justification' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
            'items' => ['nullable', 'array'],
            'items.*.item_id' => ['required_with:items', 'exists:inventory_items,id'],
            'items.*.requested_quantity' => ['required_with:items', 'numeric', 'min:0.001'],
            'items.*.unit_price' => ['required_with:items', 'numeric', 'min:0'],
            'items.*.needed_by' => ['nullable', 'date'],
            'items.*.notes' => ['nullable', 'string'],
        ];
    }
}
