<?php

namespace App\Modules\NursingChecklists\Http\Requests;

use App\Modules\NursingChecklists\Enums\NursingChecklistItemStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AnswerNursingChecklistItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('nursing_checklists.run') ?? false;
    }

    public function rules(): array
    {
        return [
            'value' => ['nullable', 'string'],
            'checked' => ['nullable', 'boolean'],
            'status' => ['nullable', Rule::in(array_column(NursingChecklistItemStatus::cases(), 'value'))],
            'notes' => ['nullable', 'string'],
            'not_applicable' => ['nullable', 'boolean'],
            'metadata' => ['nullable', 'array'],
        ];
    }
}
