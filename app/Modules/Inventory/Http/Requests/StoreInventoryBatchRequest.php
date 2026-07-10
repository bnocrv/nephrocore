<?php

namespace App\Modules\Inventory\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreInventoryBatchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('inventory_batches.create') ?? false;
    }

    public function rules(): array
    {
        return ['unit_id' => ['nullable', 'integer', Rule::exists('units', 'id')->where('id', session('current_unit_id'))], 'item_id' => ['required', 'integer', Rule::exists('inventory_items', 'id')->where('unit_id', session('current_unit_id'))], 'supplier_id' => ['nullable', 'integer', 'exists:inventory_suppliers,id'], 'location_id' => ['nullable', 'integer', Rule::exists('inventory_locations', 'id')->where('unit_id', session('current_unit_id'))], 'batch_number' => ['required', 'string', 'max:120'], 'manufacture_date' => ['nullable', 'date'], 'expiration_date' => ['nullable', 'date'], 'quantity_available' => ['nullable', 'numeric', 'min:0'], 'unit_cost' => ['nullable', 'numeric', 'min:0']];
    }
}
