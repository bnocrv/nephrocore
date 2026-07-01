<?php

namespace App\Modules\Clinical\Http\Requests;

use App\Modules\Clinical\Enums\ExamAttachmentType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UploadExamResultAttachmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('exam_attachments.upload') ?? false;
    }

    public function rules(): array
    {
        return ['file' => ['required', 'file', 'max:10240', 'mimes:pdf,jpg,jpeg,png,webp,doc,docx'], 'attachment_type' => ['required', Rule::enum(ExamAttachmentType::class)], 'description' => ['nullable', 'string', 'max:1000'], 'exam_request_item_id' => ['nullable', 'exists:exam_request_items,id'], 'create_patient_document' => ['sometimes', 'boolean']];
    }
}
