<?php

namespace App\Modules\Financial\Policies;

use App\Models\User;
use App\Modules\Financial\Models\FinancialReportRun;

class FinancialReportPolicy
{
    public function viewAny(User $u): bool
    {
        return $u->hasPermission('financial_reports.view');
    }

    public function view(User $u, FinancialReportRun $m): bool
    {
        return $u->hasPermission('financial_reports.view') && $this->unit($u, $m->unit_id);
    }

    public function download(User $u, FinancialReportRun $m): bool
    {
        return $u->hasPermission('financial_reports.download') && $this->unit($u, $m->unit_id);
    }

    private function unit(User $u, ?int $id): bool
    {
        return $u->isMaster() || $id === null || ! session('current_unit_id') || (int) session('current_unit_id') === $id;
    }
}
