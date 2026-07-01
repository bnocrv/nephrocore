<?php

namespace App\Modules\Financial\Policies;

use App\Models\User;
use App\Modules\Financial\Models\FinancialKpiSnapshot;

class FinancialKpiSnapshotPolicy
{
    public function viewAny(User $u): bool
    {
        return $u->hasPermission('financial_kpis.view');
    }

    public function view(User $u, FinancialKpiSnapshot $m): bool
    {
        return $this->viewAny($u) && ($m->unit_id === null || (int) session('current_unit_id') === $m->unit_id);
    }

    public function generate(User $u): bool
    {
        return $u->hasPermission('financial_kpis.generate');
    }
}
