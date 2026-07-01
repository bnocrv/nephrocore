<?php

namespace App\Modules\Financial\Policies;

use App\Models\User;
use App\Modules\Financial\Models\FinancialTransaction;

class FinancialTransactionPolicy
{
    public function viewAny(User $u): bool
    {
        return $u->hasPermission('financial_transactions.view') || $u->hasPermission('financial.view');
    }

    public function view(User $u, FinancialTransaction $t): bool
    {
        return $this->same($t) && ($u->hasPermission('financial_transactions.view') || $u->hasPermission('financial.view'));
    }

    public function create(User $u): bool
    {
        return $u->hasPermission('financial_transactions.create');
    }

    public function update(User $u, FinancialTransaction $t): bool
    {
        return $this->same($t) && $u->hasPermission('financial_transactions.update');
    }

    public function pay(User $u, FinancialTransaction $t): bool
    {
        return $this->same($t) && $u->hasPermission('financial_transactions.pay');
    }

    public function receive(User $u, FinancialTransaction $t): bool
    {
        return $this->same($t) && $u->hasPermission('financial_transactions.receive');
    }

    public function cancel(User $u, FinancialTransaction $t): bool
    {
        return $this->same($t) && $u->hasPermission('financial_transactions.cancel');
    }

    private function same(FinancialTransaction $t): bool
    {
        return ! session('current_unit_id') || (int) $t->unit_id === (int) session('current_unit_id');
    }
}
