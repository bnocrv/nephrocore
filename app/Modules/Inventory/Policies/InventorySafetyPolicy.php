<?php

namespace App\Modules\Inventory\Policies;

use App\Models\User;

class InventorySafetyPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('inventory_safety.view');
    }

    public function manage(User $user): bool
    {
        return $user->hasPermission('inventory_safety.manage') && ! $user->hasRole('auditor');
    }

    public function block(User $user): bool
    {
        return $user->hasPermission('inventory_safety.block') && ! $user->hasRole('auditor');
    }

    public function release(User $user): bool
    {
        return $user->hasPermission('inventory_safety.release') && ! $user->hasRole('auditor');
    }

    public function dispose(User $user): bool
    {
        return $user->hasPermission('inventory_safety.dispose') && ! $user->hasRole('auditor');
    }
}
