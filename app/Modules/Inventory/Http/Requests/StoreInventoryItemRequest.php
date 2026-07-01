<?php

namespace App\Modules\Inventory\Http\Requests;

use App\Modules\Inventory\Enums\InventoryItemType;
use App\Modules\Inventory\Enums\InventoryUnitOfMeasure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreInventoryItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission($this->isMethod('put') ? 'inventory_items.update' : 'inventory_items.create') ?? false;
    }

    public function rules(): array
    {
        return ['unit_id' => ['nullable', 'integer', 'exists:units,id'], 'category_id' => ['nullable', 'integer', 'exists:inventory_categories,id'], 'name' => ['required', 'string', 'max:255'], 'code' => ['required', 'string', 'max:80'], 'description' => ['nullable', 'string'], 'item_type' => ['required', Rule::enum(InventoryItemType::class)], 'unit_of_measure' => ['required', Rule::enum(InventoryUnitOfMeasure::class)], 'controlled' => ['boolean'], 'medication' => ['boolean'], 'dialysis_supply' => ['boolean'], 'requires_batch' => ['boolean'], 'requires_expiration' => ['boolean'], 'minimum_stock' => ['nullable', 'numeric', 'min:0'], 'maximum_stock' => ['nullable', 'numeric', 'min:0'], 'reorder_point' => ['nullable', 'numeric', 'min:0'], 'active' => ['boolean']];
    }
}
