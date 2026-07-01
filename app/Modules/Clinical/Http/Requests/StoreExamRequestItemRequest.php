<?php

namespace App\Modules\Clinical\Http\Requests;

use App\Modules\Clinical\Enums\ExamCategory;
use App\Modules\Clinical\Enums\ExamRequestPriority;
use App\Modules\Clinical\Enums\ExamSampleType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreExamRequestItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('exam_requests.update') ?? false;
    }

    public function rules(): array
    {
        return ['exam_catalog_item_id' => ['nullable', 'exists:exam_catalog_items,id'], 'exam_name' => ['required_without:exam_catalog_item_id', 'nullable', 'string', 'max:180'], 'exam_code' => ['nullable', 'string', 'max:80'], 'category' => ['nullable', Rule::enum(ExamCategory::class)], 'sample_type' => ['nullable', Rule::enum(ExamSampleType::class)], 'priority' => ['nullable', Rule::enum(ExamRequestPriority::class)], 'reference_range' => ['nullable', 'string', 'max:180'], 'result_unit' => ['nullable', 'string', 'max:60']];
    }
}
