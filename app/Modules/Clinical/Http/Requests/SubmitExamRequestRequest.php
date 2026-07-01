<?php

namespace App\Modules\Clinical\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SubmitExamRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('exam_requests.submit') ?? false;
    }

    public function rules(): array
    {
        return [];
    }
}
