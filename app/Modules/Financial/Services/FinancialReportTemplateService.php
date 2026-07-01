<?php

namespace App\Modules\Financial\Services;

use App\Models\User;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Financial\Models\FinancialReportTemplate;

class FinancialReportTemplateService
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function create(array $data, User $actor): FinancialReportTemplate
    {
        $template = FinancialReportTemplate::query()->create($data + ['unit_id' => $data['unit_id'] ?? session('current_unit_id'), 'created_by' => $actor->id, 'updated_by' => $actor->id]);
        $this->audit->info('financial_report.template_created', $template, ['unit_id' => $template->unit_id]);

        return $template;
    }

    public function update(FinancialReportTemplate $template, array $data, User $actor): FinancialReportTemplate
    {
        $template->update($data + ['updated_by' => $actor->id]);
        $this->audit->info('financial_report.template_updated', $template);

        return $template->refresh();
    }
}
