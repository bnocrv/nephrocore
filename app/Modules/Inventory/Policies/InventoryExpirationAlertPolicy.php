<?php

namespace App\Modules\Inventory\Policies;

use App\Models\User;
use App\Modules\Inventory\Models\InventoryExpirationAlert;

class InventoryExpirationAlertPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('inventory_expiration_alerts.view');
    }

    public function view(User $user, InventoryExpirationAlert $alert): bool
    {
        return $this->viewAny($user) && ($user->isMaster() || (int) session('current_unit_id') === (int) $alert->unit_id);
    }

    public function resolve(User $user, InventoryExpirationAlert $alert): bool
    {
        return $user->hasPermission('inventory_expiration_alerts.resolve') && ! $user->hasRole('auditor') && $this->view($user, $alert);
    }
}
