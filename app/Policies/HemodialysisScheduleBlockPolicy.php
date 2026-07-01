<?php

namespace App\Policies;

use App\Models\User;
use App\Modules\Dialysis\Models\HemodialysisScheduleBlock;

class HemodialysisScheduleBlockPolicy
{
    public function viewAny(User $u): bool
    {
        return $u->hasPermission('hemodialysis_schedule_blocks.view');
    }

    public function manage(User $u, ?HemodialysisScheduleBlock $m = null): bool
    {
        return $u->hasPermission('hemodialysis_schedule_blocks.manage') && ! $u->hasRole('auditor') && (! $m || ! session('current_unit_id') || (int) session('current_unit_id') === $m->unit_id);
    }
}
