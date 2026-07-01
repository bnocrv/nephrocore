<?php

namespace App\Modules\Sus\Policies;

use App\Models\User;
use App\Modules\Sus\Models\SusBilling;

class SusBillingPolicy
{
    public function view(User $u, SusBilling $m): bool
    {
        return $u->hasPermission('sus_billings.view') && $this->unit($m);
    }

    public function export(User $u, SusBilling $m): bool
    {
        return $u->hasPermission('sus_billings.export') && $this->unit($m);
    }

    private function unit($m): bool
    {
        return (int) $m->unit_id === (int) session('current_unit_id');
    }
}
