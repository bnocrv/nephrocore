<?php

namespace App\Modules\Clinical\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReviewExamResultRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('exam_results.review') ?? false;
    }

    public function rules(): array
    {
        return [];
    }
}
