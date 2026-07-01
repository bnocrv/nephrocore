<?php

namespace App\Modules\Inventory\Policies;

use App\Models\User;
use App\Modules\Inventory\Models\InventoryBatchTraceReport;

class InventoryBatchTraceReportPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('inventory_traceability.reports');
    }

    public function view(User $user, InventoryBatchTraceReport $report): bool
    {
        return $this->viewAny($user) && ($user->isMaster() || (int) session('current_unit_id') === (int) $report->unit_id);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('inventory_traceability.reports');
    }
}
