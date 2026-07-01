<?php

namespace App\Policies;

use App\Models\User;
use App\Modules\Dialysis\Models\HemodialysisScheduleTemplate;

class HemodialysisScheduleTemplatePolicy
{
    public function viewAny(User $u): bool
    {
        return $u->hasPermission('hemodialysis_schedule.view');
    }

    public function view(User $u, HemodialysisScheduleTemplate $m): bool
    {
        return $u->hasPermission('hemodialysis_schedule.view') && (! session('current_unit_id') || (int) session('current_unit_id') === $m->unit_id);
    }

    public function create(User $u): bool
    {
        return $u->hasPermission('hemodialysis_schedule.manage') && ! $u->hasRole('auditor');
    }

    public function update(User $u, HemodialysisScheduleTemplate $m): bool
    {
        return $u->hasPermission('hemodialysis_schedule.manage') && ! $u->hasRole('auditor') && (! session('current_unit_id') || (int) session('current_unit_id') === $m->unit_id);
    }
}
