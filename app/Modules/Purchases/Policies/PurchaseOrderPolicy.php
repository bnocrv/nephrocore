<?php

namespace App\Modules\Purchases\Policies;

use App\Models\User;
use App\Modules\Purchases\Models\PurchaseOrder;

class PurchaseOrderPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('purchase_orders.view') || $user->hasPermission('purchases.view');
    }

    public function view(User $user, PurchaseOrder $order): bool
    {
        return $this->viewAny($user) && $this->unit($user, $order->unit_id);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('purchase_orders.create') && ! $user->hasRole('auditor');
    }

    public function update(User $user, PurchaseOrder $order): bool
    {
        return $user->hasPermission('purchase_orders.update') && ! $user->hasRole('auditor') && $this->unit($user, $order->unit_id);
    }

    public function approve(User $user, PurchaseOrder $order): bool
    {
        return $user->hasPermission('purchase_orders.approve') && ! $user->hasRole('auditor') && $this->unit($user, $order->unit_id);
    }

    public function cancel(User $user, PurchaseOrder $order): bool
    {
        return $user->hasPermission('purchase_orders.cancel') && ! $user->hasRole('auditor') && $this->unit($user, $order->unit_id);
    }

    public function close(User $user, PurchaseOrder $order): bool
    {
        return $user->hasPermission('purchase_orders.close') && ! $user->hasRole('auditor') && $this->unit($user, $order->unit_id);
    }

    private function unit(User $user, int $unitId): bool
    {
        return $user->isMaster() || (int) session('current_unit_id') === $unitId;
    }
}
