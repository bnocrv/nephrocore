<?php

namespace App\Modules\NursingSAE\NIC\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SearchNicCatalogRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['q' => ['nullable', 'string', 'max:120'], 'domain_id' => ['nullable', 'integer', 'exists:nic_domains,id'], 'class_id' => ['nullable', 'integer', 'exists:nic_classes,id'], 'nanda_diagnosis_id' => ['nullable', 'integer', 'exists:nanda_diagnoses,id']];
    }
}
