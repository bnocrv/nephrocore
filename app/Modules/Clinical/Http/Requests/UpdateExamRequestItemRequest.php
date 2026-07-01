<?php

namespace App\Modules\Clinical\Http\Requests;

use App\Modules\Clinical\Enums\ExamCategory;
use App\Modules\Clinical\Enums\ExamItemStatus;
use App\Modules\Clinical\Enums\ExamRequestPriority;
use App\Modules\Clinical\Enums\ExamSampleType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateExamRequestItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('exam_requests.update') ?? false;
    }

    public function rules(): array
    {
        return ['exam_name' => ['required', 'string', 'max:180'], 'exam_code' => ['nullable', 'string', 'max:80'], 'category' => ['nullable', Rule::enum(ExamCategory::class)], 'sample_type' => ['nullable', Rule::enum(ExamSampleType::class)], 'priority' => ['nullable', Rule::enum(ExamRequestPriority::class)], 'status' => ['sometimes', Rule::enum(ExamItemStatus::class)], 'reference_range' => ['nullable', 'string', 'max:180'], 'result_unit' => ['nullable', 'string', 'max:60']];
    }
}
