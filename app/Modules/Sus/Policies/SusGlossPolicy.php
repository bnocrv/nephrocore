<?php

namespace App\Modules\Sus\Policies;

use App\Models\User;
use App\Modules\Sus\Models\SusGloss;

class SusGlossPolicy
{
    public function view(User $u, SusGloss $m): bool
    {
        return $u->hasPermission('sus_glosses.view') && $this->unit($m);
    }

    public function resolve(User $u, SusGloss $m): bool
    {
        return $u->hasPermission('sus_glosses.resolve') && $this->unit($m);
    }

    private function unit($m): bool
    {
        return (int) $m->unit_id === (int) session('current_unit_id');
    }
}
