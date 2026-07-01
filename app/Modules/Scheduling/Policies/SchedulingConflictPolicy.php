<?php

namespace App\Modules\Scheduling\Policies;

use App\Models\User;
use App\Modules\Scheduling\Enums\SchedulingSeverity;
use App\Modules\Scheduling\Models\SchedulingConflict;

class SchedulingConflictPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('scheduling_conflicts.view');
    }

    public function view(User $user): bool
    {
        return $user->hasPermission('scheduling_conflicts.view');
    }

    public function resolve(User $user): bool
    {
        return $user->hasPermission('scheduling_conflicts.resolve');
    }

    public function override(User $user, SchedulingConflict $conflict): bool
    {
        if (! $user->hasPermission('scheduling_conflicts.override')) {
            return false;
        }

        return $conflict->severity !== SchedulingSeverity::Critical || $user->hasAnyRole('master', 'administrator');
    }
}
