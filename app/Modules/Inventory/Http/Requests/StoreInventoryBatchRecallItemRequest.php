<?php

namespace App\Modules\Inventory\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreInventoryBatchRecallItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('inventory_recalls.update') ?? false;
    }

    public function rules(): array
    {
        return ['batch_id' => ['required', 'integer', 'exists:inventory_batches,id'], 'notes' => ['nullable', 'string']];
    }
}
