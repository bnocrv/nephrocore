<?php

namespace App\Modules\Inventory\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreInventoryBatchRecallRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission($this->isMethod('put') ? 'inventory_recalls.update' : 'inventory_recalls.create') ?? false;
    }

    public function rules(): array
    {
        return [
            'unit_id' => ['nullable', 'integer', 'exists:units,id'],
            'recall_number' => ['required', 'string', 'max:120'],
            'title' => ['required', 'string', 'max:180'],
            'description' => ['nullable', 'string'],
            'recall_type' => ['required', Rule::in(['supplier_recall', 'anvisa_alert', 'internal_block', 'quality_deviation', 'expiration_risk', 'contamination_risk', 'other'])],
            'severity' => ['required', Rule::in(['low', 'moderate', 'high', 'critical'])],
            'status' => ['nullable', Rule::in(['open', 'investigating', 'quarantining', 'completed', 'cancelled'])],
            'supplier_id' => ['nullable', 'integer', 'exists:inventory_suppliers,id'],
            'issued_at' => ['nullable', 'date'],
            'due_at' => ['nullable', 'date'],
        ];
    }
}
