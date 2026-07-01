<?php

namespace App\Modules\Scheduling\Policies;

use App\Models\User;

class SchedulingSuggestionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('scheduling_suggestions.view');
    }

    public function accept(User $user): bool
    {
        return $user->hasPermission('scheduling_suggestions.accept');
    }

    public function reject(User $user): bool
    {
        return $user->hasPermission('scheduling_suggestions.reject');
    }
}
