<?php

namespace App\Modules\Financial\Http\Requests;

use App\Modules\Financial\Enums\FinancialReportFormat;
use App\Modules\Financial\Enums\FinancialReportType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RunFinancialReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('financial_reports.generate') ?? false;
    }

    public function rules(): array
    {
        return ['report_type' => ['required', Rule::enum(FinancialReportType::class)], 'template_id' => ['nullable', 'exists:financial_report_templates,id'], 'month' => ['nullable', 'integer', 'between:1,12'], 'year' => ['nullable', 'integer', 'between:2020,2100'], 'format' => ['nullable', Rule::enum(FinancialReportFormat::class)]];
    }
}
