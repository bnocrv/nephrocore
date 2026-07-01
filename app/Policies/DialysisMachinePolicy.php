<?php

namespace App\Policies;

use App\Models\User;
use App\Modules\Dialysis\Models\DialysisMachine;

class DialysisMachinePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('dialysis_machines.view');
    }

    public function view(User $user, DialysisMachine $machine): bool
    {
        return $user->hasPermission('dialysis_machines.view') && $this->sameUnit($machine->unit_id);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('dialysis_machines.create') && ! $user->hasRole('auditor');
    }

    public function update(User $user, DialysisMachine $machine): bool
    {
        return $user->hasPermission('dialysis_machines.update') && ! $user->hasRole('auditor') && $this->sameUnit($machine->unit_id);
    }

    public function changeStatus(User $user, DialysisMachine $machine): bool
    {
        return $user->hasPermission('dialysis_machines.change_status') && ! $user->hasRole('auditor') && $this->sameUnit($machine->unit_id);
    }

    public function block(User $user, DialysisMachine $machine): bool
    {
        return $user->hasPermission('dialysis_machines.block') && ! $user->hasRole('auditor') && $this->sameUnit($machine->unit_id);
    }

    public function move(User $user, DialysisMachine $machine): bool
    {
        return $user->hasPermission('dialysis_machines.move') && ! $user->hasRole('auditor') && $this->sameUnit($machine->unit_id);
    }

    public function retire(User $user, DialysisMachine $machine): bool
    {
        return $user->hasPermission('dialysis_machines.retire') && ! $user->hasRole('auditor') && $this->sameUnit($machine->unit_id);
    }

    private function sameUnit(int $unitId): bool
    {
        return ! session('current_unit_id') || (int) session('current_unit_id') === $unitId;
    }
}
