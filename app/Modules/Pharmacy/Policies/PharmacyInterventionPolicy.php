<?php

namespace App\Modules\Pharmacy\Policies;

use App\Models\User;
use App\Modules\Pharmacy\Models\PharmacyIntervention;

class PharmacyInterventionPolicy
{
    public function viewAny(User $u): bool
    {
        return $u->hasPermission('pharmacy_interventions.view');
    }

    public function view(User $u, PharmacyIntervention $m): bool
    {
        return $this->viewAny($u) && ($u->isMaster() || (int) session('current_unit_id') === (int) $m->unit_id);
    }

    public function create(User $u): bool
    {
        return $u->hasPermission('pharmacy_interventions.create') && ! $u->hasRole('auditor');
    }

    public function resolve(User $u, PharmacyIntervention $m): bool
    {
        return $u->hasPermission('pharmacy_interventions.resolve') && ! $u->hasRole('auditor') && $this->view($u, $m);
    }
}
