<?php

namespace App\Modules\Scheduling\Services;

use App\Models\User;
use App\Modules\Scheduling\Models\SchedulingConflict;

class SchedulingOverrideService
{
    public function __construct(private readonly SchedulingConflictService $conflicts) {}

    public function override(SchedulingConflict $conflict, User $actor, string $justification): SchedulingConflict
    {
        return $this->conflicts->override($conflict, $actor, $justification);
    }
}
