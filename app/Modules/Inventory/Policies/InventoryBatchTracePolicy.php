<?php

namespace App\Modules\Inventory\Policies;

use App\Models\User;
use App\Modules\Inventory\Models\InventoryBatch;

class InventoryBatchTracePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('inventory_traceability.view') || $user->hasPermission('inventory.view');
    }

    public function view(User $user, InventoryBatch $batch): bool
    {
        return $this->viewAny($user) && ($user->isMaster() || (int) session('current_unit_id') === (int) $batch->unit_id);
    }

    public function patientExposure(User $user, InventoryBatch $batch): bool
    {
        return $user->hasPermission('inventory_traceability.patient_exposure') && ($user->isMaster() || (int) session('current_unit_id') === (int) $batch->unit_id);
    }

    public function reports(User $user): bool
    {
        return $user->hasPermission('inventory_traceability.reports');
    }
}
