<?php

namespace App\Modules\Inventory\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GenerateInventoryBatchTraceReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('inventory_traceability.reports') ?? false;
    }

    public function rules(): array
    {
        return [
            'unit_id' => ['nullable', 'integer', 'exists:units,id'],
            'batch_id' => ['nullable', 'integer', 'exists:inventory_batches,id'],
            'recall_id' => ['nullable', 'integer', 'exists:inventory_batch_recalls,id'],
            'item_id' => ['nullable', 'integer', 'exists:inventory_items,id'],
            'report_type' => ['required', Rule::in(['batch_full_trace', 'patient_exposure', 'recall_report', 'location_trace', 'consumption_trace'])],
            'title' => ['nullable', 'string', 'max:180'],
        ];
    }
}
