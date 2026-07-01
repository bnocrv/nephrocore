<?php

namespace App\Modules\Financial\Policies;

use App\Models\User;
use App\Modules\Financial\Models\FinancialAccount;

class FinancialAccountPolicy
{
    public function viewAny(User $u): bool
    {
        return $u->hasPermission('financial_accounts.view');
    }

    public function view(User $u, FinancialAccount $a): bool
    {
        return $this->same($a) && $u->hasPermission('financial_accounts.view');
    }

    public function create(User $u): bool
    {
        return $u->hasPermission('financial_accounts.manage');
    }

    public function update(User $u, FinancialAccount $a): bool
    {
        return $this->same($a) && $u->hasPermission('financial_accounts.manage');
    }

    private function same(FinancialAccount $a): bool
    {
        return $a->unit_id === null || ! session('current_unit_id') || (int) $a->unit_id === (int) session('current_unit_id');
    }
}
