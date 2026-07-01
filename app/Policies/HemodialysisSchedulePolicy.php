<?php

namespace App\Policies;

use App\Models\User;
use App\Modules\Dialysis\Models\HemodialysisScheduleOccurrence;

class HemodialysisSchedulePolicy
{
    public function viewAny(User $u): bool
    {
        return $u->hasPermission('hemodialysis_schedule.view');
    }

    public function view(User $u, HemodialysisScheduleOccurrence $m): bool
    {
        return $u->hasPermission('hemodialysis_schedule.view') && $this->same($m->unit_id);
    }

    public function manage(User $u, ?HemodialysisScheduleOccurrence $m = null): bool
    {
        return $u->hasPermission('hemodialysis_schedule.manage') && ! $u->hasRole('auditor') && (! $m || $this->same($m->unit_id));
    }

    protected function same(int $id): bool
    {
        return ! session('current_unit_id') || (int) session('current_unit_id') === $id;
    }
}
