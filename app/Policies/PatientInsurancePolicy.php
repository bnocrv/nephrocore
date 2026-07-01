<?php

namespace App\Policies;

use App\Models\User;
use App\Modules\Billing\Models\PatientInsurance;

class PatientInsurancePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('patient_insurances.view');
    }

    public function view(User $user, PatientInsurance $insurance): bool
    {
        return $user->hasPermission('patient_insurances.view') && $this->unit($user, $insurance->unit_id);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('patient_insurances.create') && ! $user->hasRole('auditor');
    }

    public function update(User $user, PatientInsurance $insurance): bool
    {
        return $user->hasPermission('patient_insurances.update') && ! $user->hasRole('auditor') && $this->unit($user, $insurance->unit_id);
    }

    public function activate(User $user, PatientInsurance $insurance): bool
    {
        return $user->hasPermission('patient_insurances.activate') && $this->unit($user, $insurance->unit_id);
    }

    public function deactivate(User $user, PatientInsurance $insurance): bool
    {
        return $user->hasPermission('patient_insurances.deactivate') && $this->unit($user, $insurance->unit_id);
    }

    private function unit(User $user, int $unitId): bool
    {
        return $user->isMaster() || (int) session('current_unit_id') === $unitId;
    }
}
