<?php

namespace App\Modules\Inventory\Policies;

use App\Models\User;
use App\Modules\Inventory\Models\InventoryTransferRequest;

class InventoryTransferPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('inventory_transfers.view') || $user->hasPermission('inventory.view');
    }

    public function view(User $user, InventoryTransferRequest $transfer): bool
    {
        return $this->viewAny($user) && ($user->isMaster() || (int) session('current_unit_id') === (int) $transfer->unit_id);
    }

    public function request(User $user): bool
    {
        return $user->hasPermission('inventory_transfers.request') && ! $user->hasRole('auditor');
    }

    public function approve(User $user, InventoryTransferRequest $transfer): bool
    {
        return $user->hasPermission('inventory_transfers.approve') && ! $user->hasRole('auditor') && ($user->isMaster() || (int) session('current_unit_id') === (int) $transfer->unit_id);
    }

    public function complete(User $user, InventoryTransferRequest $transfer): bool
    {
        return $user->hasPermission('inventory_transfers.complete') && ! $user->hasRole('auditor') && ($user->isMaster() || (int) session('current_unit_id') === (int) $transfer->unit_id);
    }
}
