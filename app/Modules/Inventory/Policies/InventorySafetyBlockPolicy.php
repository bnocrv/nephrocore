<?php

namespace App\Modules\Inventory\Policies;

use App\Models\User;
use App\Modules\Inventory\Models\InventorySafetyBlock;

class InventorySafetyBlockPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('inventory_safety.view');
    }

    public function view(User $user, InventorySafetyBlock $block): bool
    {
        return $this->viewAny($user) && ($user->isMaster() || (int) session('current_unit_id') === (int) $block->unit_id);
    }

    public function release(User $user, InventorySafetyBlock $block): bool
    {
        return $user->hasPermission('inventory_safety.release') && ! $user->hasRole('auditor') && $this->view($user, $block);
    }
}
