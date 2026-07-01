<?php

namespace App\Modules\Purchases\Policies;

use App\Models\User;
use App\Modules\Purchases\Models\PurchaseSupplierQualification;

class SupplierQualificationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('supplier_qualifications.view');
    }

    public function view(User $user, PurchaseSupplierQualification $qualification): bool
    {
        return $this->viewAny($user);
    }

    public function manage(User $user): bool
    {
        return $user->hasPermission('supplier_qualifications.manage') && ! $user->hasRole('auditor');
    }
}
