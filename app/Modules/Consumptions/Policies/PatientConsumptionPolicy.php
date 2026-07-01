<?php

namespace App\Modules\Consumptions\Policies;

use App\Models\User;
use App\Modules\Consumptions\Models\PatientConsumption;

class PatientConsumptionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('patient_consumptions.view');
    }

    public function view(User $user, PatientConsumption $consumption): bool
    {
        return $this->sameUnit($consumption) && $user->hasPermission('patient_consumptions.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('patient_consumptions.create');
    }

    public function update(User $user, PatientConsumption $consumption): bool
    {
        return $this->sameUnit($consumption) && $user->hasPermission('patient_consumptions.update');
    }

    public function confirm(User $user, PatientConsumption $consumption): bool
    {
        return $this->sameUnit($consumption) && $user->hasPermission('patient_consumptions.confirm');
    }

    public function cancel(User $user, PatientConsumption $consumption): bool
    {
        return $this->sameUnit($consumption) && $user->hasPermission('patient_consumptions.cancel');
    }

    private function sameUnit(PatientConsumption $consumption): bool
    {
        return ! session('current_unit_id') || (int) $consumption->unit_id === (int) session('current_unit_id');
    }
}
