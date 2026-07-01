<?php

namespace App\Modules\Inventory\Policies;

use App\Models\User;

class InventoryAlertPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('inventory_alerts.view') || $user->hasPermission('inventory.view');
    }
}
