<?php

namespace App\Modules\Inventory\Policies;

use App\Models\User;
use App\Modules\Inventory\Models\InventoryItem;

class InventoryItemPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('inventory_items.view') || $user->hasPermission('inventory.view');
    }

    public function view(User $user, InventoryItem $item): bool
    {
        return $this->viewAny($user) && $this->unit($user, $item->unit_id);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('inventory_items.create') && ! $user->hasRole('auditor');
    }

    public function update(User $user, InventoryItem $item): bool
    {
        return $user->hasPermission('inventory_items.update') && ! $user->hasRole('auditor') && $this->unit($user, $item->unit_id) && (! $item->controlled || $user->hasPermission('inventory_controlled_items.manage'));
    }

    private function unit(User $user, ?int $unitId): bool
    {
        return $user->isMaster() || $unitId === null || (int) session('current_unit_id') === (int) $unitId;
    }
}
