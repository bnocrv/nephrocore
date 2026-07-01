<?php

namespace App\Modules\Consumptions\Policies;

use App\Models\User;
use App\Modules\Consumptions\Models\PatientConsumptionItem;

class PatientConsumptionItemPolicy
{
    public function view(User $user, PatientConsumptionItem $item): bool
    {
        return $this->sameUnit($item) && $user->hasPermission('patient_consumptions.view');
    }

    public function return(User $user, PatientConsumptionItem $item): bool
    {
        return $this->sameUnit($item) && $user->hasPermission('patient_consumptions.return');
    }

    public function waste(User $user, PatientConsumptionItem $item): bool
    {
        return $this->sameUnit($item) && $user->hasPermission('patient_consumptions.waste');
    }

    private function sameUnit(PatientConsumptionItem $item): bool
    {
        return ! session('current_unit_id') || (int) $item->unit_id === (int) session('current_unit_id');
    }
}
