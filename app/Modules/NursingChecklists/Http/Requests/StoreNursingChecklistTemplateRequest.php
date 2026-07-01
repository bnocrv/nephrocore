<?php

namespace App\Modules\NursingChecklists\Http\Requests;

use App\Modules\NursingChecklists\Enums\NursingChecklistContextType;
use App\Modules\NursingChecklists\Enums\NursingChecklistType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreNursingChecklistTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('nursing_checklist_templates.create') ?? false;
    }

    public function rules(): array
    {
        return [
            'unit_id' => ['nullable', 'integer', 'exists:units,id'],
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string'],
            'checklist_type' => ['required', Rule::in(array_column(NursingChecklistType::cases(), 'value'))],
            'context_type' => ['required', Rule::in(array_column(NursingChecklistContextType::cases(), 'value'))],
            'active' => ['nullable', 'boolean'],
            'requires_signature' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer'],
            'metadata' => ['nullable', 'array'],
        ];
    }
}
