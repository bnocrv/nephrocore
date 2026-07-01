<?php

namespace App\Modules\Scheduling\Policies;

use App\Models\User;

class SchedulingRulePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('scheduling_rules.view');
    }

    public function view(User $user): bool
    {
        return $user->hasPermission('scheduling_rules.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('scheduling_rules.manage');
    }

    public function update(User $user): bool
    {
        return $user->hasPermission('scheduling_rules.manage');
    }
}
