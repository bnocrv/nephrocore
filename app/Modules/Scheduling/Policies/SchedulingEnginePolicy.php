<?php

namespace App\Modules\Scheduling\Policies;

use App\Models\User;

class SchedulingEnginePolicy
{
    public function evaluate(User $user): bool
    {
        return $user->hasPermission('scheduling_engine.evaluate');
    }
}
