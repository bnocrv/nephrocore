<?php

namespace App\Modules\Financial\Policies;

use App\Models\User;

class FinancialAnalysisPolicy
{
    public function view(User $u): bool
    {
        return $u->hasPermission('financial_analysis.view');
    }

    public function costs(User $u): bool
    {
        return $u->hasPermission('financial_analysis.costs');
    }

    public function revenues(User $u): bool
    {
        return $u->hasPermission('financial_analysis.revenues');
    }

    public function glosses(User $u): bool
    {
        return $u->hasPermission('financial_analysis.glosses');
    }

    public function comparative(User $u): bool
    {
        return $u->hasPermission('financial_analysis.comparative');
    }
}
