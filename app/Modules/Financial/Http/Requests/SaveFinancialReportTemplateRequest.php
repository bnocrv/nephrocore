<?php

namespace App\Modules\Financial\Http\Requests;

use App\Modules\Financial\Enums\FinancialReportType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveFinancialReportTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('financial_reports.manage_templates') ?? false;
    }

    public function rules(): array
    {
        return ['name' => ['required', 'string', 'max:160'], 'code' => ['required', 'string', 'max:80'], 'description' => ['nullable', 'string'], 'report_type' => ['required', Rule::enum(FinancialReportType::class)], 'active' => ['nullable', 'boolean'], 'default_filters' => ['nullable', 'array'], 'visible_to_roles' => ['nullable', 'array'], 'sort_order' => ['nullable', 'integer'], 'metadata' => ['nullable', 'array']];
    }
}
