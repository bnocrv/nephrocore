<?php

namespace App\Modules\InsuranceBilling\Policies;

use App\Models\User;

class InsuranceBillingBatchPolicy
{
    public function view(User $u, $m): bool
    {
        return $u->hasPermission('insurance_billing_batches.view') && (int) $m->unit_id === (int) session('current_unit_id');
    }

    public function export(User $u, $m): bool
    {
        return $u->hasPermission('insurance_billing_batches.export') && $this->view($u, $m);
    }
}
