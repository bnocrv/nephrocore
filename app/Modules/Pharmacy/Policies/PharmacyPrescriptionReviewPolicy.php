<?php

namespace App\Modules\Pharmacy\Policies;

use App\Models\User;
use App\Modules\Pharmacy\Models\PharmacyPrescriptionReview;

class PharmacyPrescriptionReviewPolicy
{
    public function viewAny(User $u): bool
    {
        return $u->hasPermission('pharmacy_reviews.view') || $u->hasPermission('pharmacy.view');
    }

    public function view(User $u, PharmacyPrescriptionReview $m): bool
    {
        return $this->viewAny($u) && ($u->isMaster() || (int) session('current_unit_id') === (int) $m->unit_id);
    }

    public function approve(User $u, PharmacyPrescriptionReview $m): bool
    {
        return $u->hasPermission('pharmacy_reviews.approve') && ! $u->hasRole('auditor') && $this->view($u, $m);
    }

    public function reject(User $u, PharmacyPrescriptionReview $m): bool
    {
        return $u->hasPermission('pharmacy_reviews.reject') && ! $u->hasRole('auditor') && $this->view($u, $m);
    }
}
