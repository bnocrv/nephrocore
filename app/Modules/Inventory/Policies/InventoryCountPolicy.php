<?php

namespace App\Modules\Inventory\Policies;

use App\Models\User;
use App\Modules\Inventory\Models\InventoryCount;

class InventoryCountPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('inventory_counts.view') || $user->hasPermission('inventory.view');
    }

    public function view(User $user, InventoryCount $count): bool
    {
        return $this->viewAny($user) && ($user->isMaster() || (int) session('current_unit_id') === (int) $count->unit_id);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('inventory_counts.create') && ! $user->hasRole('auditor');
    }

    public function adjust(User $user, InventoryCount $count): bool
    {
        return $user->hasPermission('inventory_counts.adjust') && ! $user->hasRole('auditor') && ($user->isMaster() || (int) session('current_unit_id') === (int) $count->unit_id);
    }
}
