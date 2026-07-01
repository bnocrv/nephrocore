<?php

namespace App\Policies;

use App\Models\User;
use App\Modules\Dialysis\Models\DialysisMachine;
use App\Modules\Dialysis\Models\DialysisMachineEvent;

class DialysisMachineEventPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('dialysis_machine_events.view');
    }

    public function view(User $user, DialysisMachineEvent $event): bool
    {
        return $user->hasPermission('dialysis_machine_events.view') && $this->sameUnit($event->unit_id);
    }

    public function create(User $user, DialysisMachine $machine): bool
    {
        return $user->hasPermission('dialysis_machine_events.create') && ! $user->hasRole('auditor') && $this->sameUnit($machine->unit_id);
    }

    public function resolve(User $user, DialysisMachineEvent $event): bool
    {
        return $user->hasPermission('dialysis_machine_events.resolve') && ! $user->hasRole('auditor') && $this->sameUnit($event->unit_id);
    }

    private function sameUnit(int $unitId): bool
    {
        return ! session('current_unit_id') || (int) session('current_unit_id') === $unitId;
    }
}
