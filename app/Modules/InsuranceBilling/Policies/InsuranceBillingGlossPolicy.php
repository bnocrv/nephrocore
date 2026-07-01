<?php

namespace App\Modules\InsuranceBilling\Policies;

use App\Models\User;

class InsuranceBillingGlossPolicy
{
    public function view(User $u, $m): bool
    {
        return $u->hasPermission('insurance_billing_glosses.view') && (int) $m->unit_id === (int) session('current_unit_id');
    }
}
