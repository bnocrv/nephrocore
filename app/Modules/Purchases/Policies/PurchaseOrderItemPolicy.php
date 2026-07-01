<?php

namespace App\Modules\Purchases\Policies;

use App\Models\User;
use App\Modules\Purchases\Models\PurchaseOrderItem;

class PurchaseOrderItemPolicy
{
    public function view(User $user, PurchaseOrderItem $item): bool
    {
        return $user->hasPermission('purchase_orders.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('purchase_orders.update') && ! $user->hasRole('auditor');
    }

    public function update(User $user, PurchaseOrderItem $item): bool
    {
        return $user->hasPermission('purchase_orders.update') && ! $user->hasRole('auditor');
    }
}
