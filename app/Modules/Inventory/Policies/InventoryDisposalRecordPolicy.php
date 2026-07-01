<?php

namespace App\Modules\Inventory\Policies;

use App\Models\User;
use App\Modules\Inventory\Models\InventoryDisposalRecord;

class InventoryDisposalRecordPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('inventory_safety.view');
    }

    public function view(User $user, InventoryDisposalRecord $record): bool
    {
        return $this->viewAny($user) && ($user->isMaster() || (int) session('current_unit_id') === (int) $record->unit_id);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('inventory_safety.dispose') && ! $user->hasRole('auditor');
    }
}
