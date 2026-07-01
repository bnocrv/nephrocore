<?php

namespace App\Policies;

use App\Models\User;
use App\Modules\Dialysis\Models\HemodialysisShift;

class HemodialysisShiftPolicy
{
    public function viewAny(User $u): bool
    {
        return $u->hasPermission('hemodialysis_shifts.view');
    }

    public function view(User $u, HemodialysisShift $m): bool
    {
        return $u->hasPermission('hemodialysis_shifts.view') && $this->same($m->unit_id);
    }

    public function manage(User $u, ?HemodialysisShift $m = null): bool
    {
        return $u->hasPermission('hemodialysis_shifts.manage') && ! $u->hasRole('auditor') && (! $m || $this->same($m->unit_id));
    }

    private function same(int $id): bool
    {
        return ! session('current_unit_id') || (int) session('current_unit_id') === $id;
    }
}
