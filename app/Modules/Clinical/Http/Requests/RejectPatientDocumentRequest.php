<?php

namespace App\Modules\Clinical\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RejectPatientDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('patient_documents.reject') ?? false;
    }

    public function rules(): array
    {
        return ['rejection_reason' => ['required', 'string', 'min:5', 'max:1000']];
    }
}
