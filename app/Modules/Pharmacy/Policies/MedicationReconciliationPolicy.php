<?php

namespace App\Modules\Pharmacy\Policies;

use App\Models\User;
use App\Modules\Pharmacy\Models\PharmacyMedicationReconciliation;

class MedicationReconciliationPolicy
{
    public function viewAny(User $u): bool
    {
        return $u->hasPermission('medication_reconciliations.view');
    }

    public function view(User $u, PharmacyMedicationReconciliation $m): bool
    {
        return $this->viewAny($u) && ($u->isMaster() || (int) session('current_unit_id') === (int) $m->unit_id);
    }

    public function create(User $u): bool
    {
        return $u->hasPermission('medication_reconciliations.create') && ! $u->hasRole('auditor');
    }

    public function update(User $u, PharmacyMedicationReconciliation $m): bool
    {
        return $u->hasPermission('medication_reconciliations.update') && ! $u->hasRole('auditor') && $this->view($u, $m);
    }

    public function complete(User $u, PharmacyMedicationReconciliation $m): bool
    {
        return $u->hasPermission('medication_reconciliations.complete') && ! $u->hasRole('auditor') && $this->view($u, $m);
    }
}
