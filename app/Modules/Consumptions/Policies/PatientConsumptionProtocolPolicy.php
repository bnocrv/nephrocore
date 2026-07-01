<?php

namespace App\Modules\Consumptions\Policies;

use App\Models\User;
use App\Modules\Consumptions\Models\PatientConsumptionProtocol;

class PatientConsumptionProtocolPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('patient_consumption_protocols.view');
    }

    public function view(User $user, PatientConsumptionProtocol $protocol): bool
    {
        return $this->sameUnit($protocol) && $user->hasPermission('patient_consumption_protocols.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('patient_consumption_protocols.manage');
    }

    public function update(User $user, PatientConsumptionProtocol $protocol): bool
    {
        return $this->sameUnit($protocol) && $user->hasPermission('patient_consumption_protocols.manage');
    }

    private function sameUnit(PatientConsumptionProtocol $protocol): bool
    {
        return $protocol->unit_id === null || ! session('current_unit_id') || (int) $protocol->unit_id === (int) session('current_unit_id');
    }
}
