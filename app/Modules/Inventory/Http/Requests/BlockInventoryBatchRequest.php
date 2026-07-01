<?php

namespace App\Modules\Inventory\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BlockInventoryBatchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('inventory_safety.block') ?? false;
    }

    public function rules(): array
    {
        return ['block_type' => ['required', Rule::in(['expired', 'recall', 'quarantine', 'quality_deviation', 'contamination_risk', 'manual'])], 'reason' => ['required', 'string', 'max:2000']];
    }
}
