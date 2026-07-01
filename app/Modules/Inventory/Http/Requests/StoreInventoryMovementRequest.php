<?php

namespace App\Modules\Inventory\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreInventoryMovementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('inventory_movements.entry') || $this->user()?->hasPermission('inventory_movements.exit') || $this->user()?->hasPermission('inventory_movements.adjust');
    }

    public function rules(): array
    {
        return ['unit_id' => ['nullable', 'integer', 'exists:units,id'], 'item_id' => ['required', 'integer', 'exists:inventory_items,id'], 'batch_id' => ['nullable', 'integer', 'exists:inventory_batches,id'], 'location_id' => ['nullable', 'integer', 'exists:inventory_locations,id'], 'quantity' => ['required', 'numeric'], 'unit_cost' => ['nullable', 'numeric', 'min:0'], 'reason' => ['nullable', 'string'], 'override_expired' => ['boolean']];
    }
}
