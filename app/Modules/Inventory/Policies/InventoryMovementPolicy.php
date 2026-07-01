<?php

namespace App\Modules\Inventory\Policies;

use App\Models\User;
use App\Modules\Inventory\Models\InventoryMovement;

class InventoryMovementPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('inventory_movements.view') || $user->hasPermission('inventory.view');
    }

    public function view(User $user, InventoryMovement $movement): bool
    {
        return $this->viewAny($user) && ($user->isMaster() || (int) session('current_unit_id') === (int) $movement->unit_id);
    }

    public function entry(User $user): bool
    {
        return $user->hasPermission('inventory_movements.entry') && ! $user->hasRole('auditor');
    }

    public function exit(User $user): bool
    {
        return $user->hasPermission('inventory_movements.exit') && ! $user->hasRole('auditor');
    }

    public function adjust(User $user): bool
    {
        return $user->hasPermission('inventory_movements.adjust') && ! $user->hasRole('auditor');
    }
}
