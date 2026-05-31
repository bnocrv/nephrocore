<?php

namespace App\Policies;

use App\Models\User;
use App\Modules\Administration\Models\Unit;

class UnitPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('units.view');
    }

    public function view(User $user, Unit $unit): bool
    {
        return $user->hasPermission('units.view')
            || ($user->hasPermission('units.switch') && $user->activeUnits()->whereKey($unit->id)->exists());
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('units.create');
    }

    public function update(User $user, Unit $unit): bool
    {
        return $user->hasPermission('units.update');
    }

    public function delete(User $user, Unit $unit): bool
    {
        return $user->hasPermission('units.delete');
    }

    public function switch(User $user, Unit $unit): bool
    {
        return $user->hasPermission('units.switch')
            && ($user->isMaster() || $user->activeUnits()->whereKey($unit->id)->exists());
    }

    public function assignUsers(User $user, Unit $unit): bool
    {
        return $user->hasPermission('units.assign_users');
    }
}
