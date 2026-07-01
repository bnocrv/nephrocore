<?php

namespace App\Modules\Financial\Policies;

use App\Models\User;

class FinancialClosingPolicy
{
    public function execute(User $u): bool
    {
        return $u->hasPermission('financial_closing.execute');
    }
}
