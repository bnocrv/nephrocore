<?php

namespace App\Modules\Inventory\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreInventoryCountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('inventory_counts.create') ?? false;
    }

    public function rules(): array
    {
        return ['unit_id' => ['required', 'integer', 'exists:units,id'], 'location_id' => ['nullable', 'integer', 'exists:inventory_locations,id'], 'item_id' => ['required', 'integer', 'exists:inventory_items,id'], 'batch_id' => ['nullable', 'integer', 'exists:inventory_batches,id'], 'expected_quantity' => ['nullable', 'numeric', 'min:0'], 'counted_quantity' => ['required', 'numeric', 'min:0'], 'notes' => ['nullable', 'string']];
    }
}
