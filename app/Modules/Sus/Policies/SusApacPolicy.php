<?php

namespace App\Modules\Sus\Policies;

use App\Models\User;
use App\Modules\Sus\Models\SusApac;

class SusApacPolicy
{
    public function view(User $u, SusApac $m): bool
    {
        return $u->hasPermission('sus_apacs.view') && $this->unit($m);
    }

    public function update(User $u, SusApac $m): bool
    {
        return $u->hasPermission('sus_apacs.update') && $m->competency->isOpen() && $this->unit($m);
    }

    private function unit($m): bool
    {
        return (int) $m->unit_id === (int) session('current_unit_id');
    }
}
