<?php

namespace App\Modules\NursingSAE\NANDA\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SearchNandaCatalogRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['q' => ['nullable', 'string', 'max:120'], 'domain_id' => ['nullable', 'exists:nanda_domains,id'], 'class_id' => ['nullable', 'exists:nanda_classes,id'], 'diagnostic_type' => ['nullable', 'in:problem_focused,risk,health_promotion,syndrome']];
    }
}
