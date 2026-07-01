<?php

namespace App\Modules\Inventory\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreInventoryTransferRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('inventory_transfers.request') ?? false;
    }

    public function rules(): array
    {
        return ['unit_id' => ['required', 'integer', 'exists:units,id'], 'item_id' => ['required', 'integer', 'exists:inventory_items,id'], 'batch_id' => ['nullable', 'integer', 'exists:inventory_batches,id'], 'from_location_id' => ['required', 'integer', 'exists:inventory_locations,id'], 'to_location_id' => ['required', 'integer', 'different:from_location_id', 'exists:inventory_locations,id'], 'requested_quantity' => ['required', 'numeric', 'min:0.001'], 'notes' => ['nullable', 'string']];
    }
}
