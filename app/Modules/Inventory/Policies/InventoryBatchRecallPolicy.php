<?php

namespace App\Modules\Inventory\Policies;

use App\Models\User;
use App\Modules\Inventory\Models\InventoryBatchRecall;

class InventoryBatchRecallPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('inventory_recalls.view') || $user->hasPermission('inventory_traceability.view');
    }

    public function view(User $user, InventoryBatchRecall $recall): bool
    {
        return $this->viewAny($user) && ($user->isMaster() || (int) session('current_unit_id') === (int) $recall->unit_id);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('inventory_recalls.create') && ! $user->hasRole('auditor');
    }

    public function update(User $user, InventoryBatchRecall $recall): bool
    {
        return $user->hasPermission('inventory_recalls.update') && ! $user->hasRole('auditor') && ($user->isMaster() || (int) session('current_unit_id') === (int) $recall->unit_id);
    }

    public function close(User $user, InventoryBatchRecall $recall): bool
    {
        return $user->hasPermission('inventory_recalls.close') && ! $user->hasRole('auditor') && ($user->isMaster() || (int) session('current_unit_id') === (int) $recall->unit_id);
    }

    public function quarantine(User $user, InventoryBatchRecall $recall): bool
    {
        return $user->hasPermission('inventory_recalls.quarantine') && ! $user->hasRole('auditor') && ($user->isMaster() || (int) session('current_unit_id') === (int) $recall->unit_id);
    }

    public function dispose(User $user, InventoryBatchRecall $recall): bool
    {
        return $user->hasPermission('inventory_recalls.dispose') && ! $user->hasRole('auditor') && ($user->isMaster() || (int) session('current_unit_id') === (int) $recall->unit_id);
    }

    public function release(User $user, InventoryBatchRecall $recall): bool
    {
        return $user->hasPermission('inventory_recalls.release') && ! $user->hasRole('auditor') && ($user->isMaster() || (int) session('current_unit_id') === (int) $recall->unit_id);
    }
}
