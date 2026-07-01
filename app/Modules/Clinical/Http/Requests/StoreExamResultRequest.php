<?php

namespace App\Modules\Clinical\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreExamResultRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('exam_results.create') ?? false;
    }

    public function rules(): array
    {
        return ['result_value' => ['nullable', 'string', 'max:180'], 'result_unit' => ['nullable', 'string', 'max:60'], 'reference_range' => ['nullable', 'string', 'max:180'], 'result_text' => ['nullable', 'string'], 'resulted_at' => ['nullable', 'date'], 'is_abnormal' => ['sometimes', 'boolean'], 'is_critical' => ['sometimes', 'boolean'], 'critical_reason' => ['required_if:is_critical,1', 'nullable', 'string', 'max:255']];
    }
}
