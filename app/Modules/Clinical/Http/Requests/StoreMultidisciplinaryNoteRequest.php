<?php

namespace App\Modules\Clinical\Http\Requests;

use App\Modules\Clinical\Enums\MultidisciplinaryDiscipline;
use App\Modules\Clinical\Enums\MultidisciplinaryNoteConfidentiality;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMultidisciplinaryNoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('multidisciplinary_notes.create') ?? false;
    }

    public function rules(): array
    {
        return [
            'discipline' => ['required', Rule::enum(MultidisciplinaryDiscipline::class)],
            'title' => ['nullable', 'string', 'max:180'],
            'confidentiality_level' => ['required', Rule::enum(MultidisciplinaryNoteConfidentiality::class)],
            'subjective_summary' => ['nullable', 'string'],
            'objective_findings' => ['nullable', 'string'],
            'assessment' => ['nullable', 'string'],
            'plan' => ['nullable', 'string'],
            'professional_notes' => ['nullable', 'string'],
            'structured_data' => ['nullable', 'array'],
            'structured_data.*' => ['nullable', 'string'],
            'is_important' => ['sometimes', 'boolean'],
            'requires_follow_up' => ['sometimes', 'boolean'],
            'follow_up_at' => ['nullable', 'date', 'after:now'],
            'follow_up_reason' => ['nullable', 'string', 'max:255'],
        ];
    }
}
