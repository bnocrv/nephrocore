<?php

namespace App\Modules\Pharmacy\Policies;

use App\Models\User;
use App\Modules\Pharmacy\Models\PharmacyDispensation;

class PharmacyDispensationPolicy
{
    public function viewAny(User $u): bool
    {
        return $u->hasPermission('pharmacy_dispensations.view') || $u->hasPermission('pharmacy.view');
    }

    public function view(User $u, PharmacyDispensation $m): bool
    {
        return $this->viewAny($u) && ($u->isMaster() || (int) session('current_unit_id') === (int) $m->unit_id);
    }

    public function create(User $u): bool
    {
        return $u->hasPermission('pharmacy_dispensations.create') && ! $u->hasRole('auditor');
    }

    public function separate(User $u, PharmacyDispensation $m): bool
    {
        return $u->hasPermission('pharmacy_dispensations.separate') && ! $u->hasRole('auditor') && $this->view($u, $m);
    }

    public function dispense(User $u, PharmacyDispensation $m): bool
    {
        return $u->hasPermission('pharmacy_dispensations.dispense') && ! $u->hasRole('auditor') && $this->view($u, $m);
    }

    public function deliver(User $u, PharmacyDispensation $m): bool
    {
        return $u->hasPermission('pharmacy_dispensations.deliver') && ! $u->hasRole('auditor') && $this->view($u, $m);
    }

    public function cancel(User $u, PharmacyDispensation $m): bool
    {
        return $u->hasPermission('pharmacy_dispensations.cancel') && ! $u->hasRole('auditor') && $this->view($u, $m);
    }
}
