<?php

namespace App\Http\Requests\Clinical;

use App\Enums\ClinicalAlertType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreClinicalAlertRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('clinical_records.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(ClinicalAlertType::class)],
            'severity' => ['required', Rule::in(['low', 'medium', 'high', 'critical'])],
            'message' => ['required', 'string', 'max:1000'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
