<?php

namespace App\Modules\Clinical\Http\Requests;

use App\Modules\Clinical\Enums\PatientDocumentConfidentiality;
use App\Modules\Clinical\Enums\PatientDocumentStatus;
use App\Modules\Clinical\Enums\PatientDocumentType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePatientDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('patient_documents.upload') ?? false;
    }

    public function rules(): array
    {
        return [
            'category_id' => ['nullable', 'integer', 'exists:patient_document_categories,id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'document_number' => ['nullable', 'string', 'max:120'],
            'issuer' => ['nullable', 'string', 'max:160'],
            'document_type' => ['required', Rule::enum(PatientDocumentType::class)],
            'status' => ['nullable', Rule::enum(PatientDocumentStatus::class)],
            'confidentiality_level' => ['required', Rule::enum(PatientDocumentConfidentiality::class)],
            'issued_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', 'after_or_equal:issued_at'],
            'file' => ['required', 'file', 'max:10240', 'mimes:pdf,jpg,jpeg,png,webp,doc,docx'],
            'version_notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
