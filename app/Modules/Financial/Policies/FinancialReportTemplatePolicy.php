<?php

namespace App\Modules\Financial\Policies;

use App\Models\User;
use App\Modules\Financial\Models\FinancialReportTemplate;

class FinancialReportTemplatePolicy
{
    public function viewAny(User $u): bool
    {
        return $u->hasPermission('financial_reports.view');
    }

    public function view(User $u, FinancialReportTemplate $m): bool
    {
        return $u->hasPermission('financial_reports.view') && ($m->unit_id === null || (int) session('current_unit_id') === $m->unit_id);
    }

    public function create(User $u): bool
    {
        return $u->hasPermission('financial_reports.manage_templates') && ! $u->hasRole('auditor');
    }

    public function update(User $u, FinancialReportTemplate $m): bool
    {
        return $this->create($u) && $this->view($u, $m);
    }
}
