<?php

namespace App\Modules\Sus\Policies;

use App\Models\User;
use App\Modules\Sus\Models\SusCompetency;

class SusCompetencyPolicy
{
    public function view(User $u, SusCompetency $m): bool
    {
        return $u->hasPermission('sus_competencies.view') && $this->unit($m);
    }

    public function update(User $u, SusCompetency $m): bool
    {
        return $u->hasPermission('sus_competencies.manage') && $m->isOpen() && $this->unit($m);
    }

    public function close(User $u, SusCompetency $m): bool
    {
        return $u->hasPermission('sus_competencies.close') && $m->isOpen() && $this->unit($m);
    }

    private function unit($m): bool
    {
        return ! $m->unit_id || (int) $m->unit_id === (int) session('current_unit_id');
    }
}
