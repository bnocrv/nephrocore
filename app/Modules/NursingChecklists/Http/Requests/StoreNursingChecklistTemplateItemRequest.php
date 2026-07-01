<?php

namespace App\Modules\NursingChecklists\Http\Requests;

use App\Modules\NursingChecklists\Enums\NursingChecklistItemType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreNursingChecklistTemplateItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('nursing_checklist_templates.manage_items') ?? false;
    }

    public function rules(): array
    {
        return [
            'label' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'item_type' => ['required', Rule::in(array_column(NursingChecklistItemType::cases(), 'value'))],
            'required' => ['nullable', 'boolean'],
            'expected_value' => ['nullable', 'string', 'max:255'],
            'blocks_completion' => ['nullable', 'boolean'],
            'generates_alert' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer'],
            'metadata' => ['nullable', 'array'],
        ];
    }
}
