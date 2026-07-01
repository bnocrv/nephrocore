<?php

namespace App\Modules\Inventory\Policies;

use App\Models\User;
use App\Modules\Inventory\Models\InventoryBatch;

class InventoryBatchPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('inventory_batches.view') || $user->hasPermission('inventory.view');
    }

    public function view(User $user, InventoryBatch $batch): bool
    {
        return $this->viewAny($user) && ($user->isMaster() || (int) session('current_unit_id') === (int) $batch->unit_id);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('inventory_batches.create') && ! $user->hasRole('auditor');
    }

    public function update(User $user, InventoryBatch $batch): bool
    {
        return $user->hasPermission('inventory_batches.update') && ! $user->hasRole('auditor') && ($user->isMaster() || (int) session('current_unit_id') === (int) $batch->unit_id);
    }
}
