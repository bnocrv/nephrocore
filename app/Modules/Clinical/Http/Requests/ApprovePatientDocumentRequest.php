<?php

namespace App\Modules\Clinical\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ApprovePatientDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('patient_documents.approve') ?? false;
    }

    public function rules(): array
    {
        return [];
    }
}
