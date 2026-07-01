<?php

namespace App\Modules\InsuranceBilling\Policies;

use App\Models\User;

class InsuranceBillingExportPolicy
{
    public function view(User $u, $m): bool
    {
        return $u->hasPermission('insurance_billing_exports.view') && (int) $m->unit_id === (int) session('current_unit_id');
    }
}
