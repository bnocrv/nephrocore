<?php

namespace App\Modules\Inventory\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DisposeInventoryBatchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('inventory_safety.dispose') ?? false;
    }

    public function rules(): array
    {
        return ['quantity' => ['required', 'numeric', 'min:0.001'], 'disposal_reason' => ['required', Rule::in(['expired', 'recall', 'damaged', 'quality_deviation', 'contamination_risk', 'loss', 'other'])], 'disposal_method' => ['nullable', 'string', 'max:255'], 'witnessed_by' => ['nullable', 'exists:users,id'], 'notes' => ['nullable', 'string', 'max:2000']];
    }
}
