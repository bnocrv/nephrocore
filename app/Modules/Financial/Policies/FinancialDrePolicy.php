<?php

namespace App\Modules\Financial\Policies;

use App\Models\User;
use App\Modules\Financial\Models\FinancialDreSnapshot;

class FinancialDrePolicy
{
    public function viewAny(User $u): bool
    {
        return $u->hasPermission('financial_dre.view');
    }

    public function view(User $u, FinancialDreSnapshot $d): bool
    {
        return ($d->unit_id === null || ! session('current_unit_id') || (int) $d->unit_id === (int) session('current_unit_id')) && $u->hasPermission('financial_dre.view');
    }

    public function generate(User $u): bool
    {
        return $u->hasPermission('financial_dre.generate');
    }
}
