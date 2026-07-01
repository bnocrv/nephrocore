<?php

namespace App\Modules\Purchases\Policies;

use App\Models\User;
use App\Modules\Purchases\Models\PurchaseOrderReceipt;

class PurchaseReceiptPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('purchase_receipts.view');
    }

    public function view(User $user, PurchaseOrderReceipt $receipt): bool
    {
        return $this->viewAny($user) && ($user->isMaster() || (int) session('current_unit_id') === (int) $receipt->unit_id);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('purchase_receipts.create') && ! $user->hasRole('auditor');
    }

    public function post(User $user, PurchaseOrderReceipt $receipt): bool
    {
        return $user->hasPermission('purchase_receipts.post') && ! $user->hasRole('auditor');
    }

    public function cancel(User $user, PurchaseOrderReceipt $receipt): bool
    {
        return $user->hasPermission('purchase_receipts.cancel') && ! $user->hasRole('auditor');
    }
}
