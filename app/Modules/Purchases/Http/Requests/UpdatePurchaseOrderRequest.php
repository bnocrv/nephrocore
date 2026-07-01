<?php

namespace App\Modules\Purchases\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePurchaseOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('purchase_orders.update') ?? false;
    }

    public function rules(): array
    {
        return [
            'priority' => ['required', Rule::in(['routine', 'priority', 'urgent', 'emergency'])],
            'purchase_type' => ['required', Rule::in(['stock_replenishment', 'medication', 'dialysis_supply', 'equipment_part', 'emergency_purchase', 'contract'])],
            'requested_delivery_date' => ['nullable', 'date'],
            'expected_delivery_date' => ['nullable', 'date'],
            'discount_total' => ['nullable', 'numeric', 'min:0'],
            'tax_total' => ['nullable', 'numeric', 'min:0'],
            'shipping_total' => ['nullable', 'numeric', 'min:0'],
            'justification' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
