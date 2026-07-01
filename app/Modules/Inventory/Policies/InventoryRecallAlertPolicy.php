<?php

namespace App\Modules\Inventory\Policies;

use App\Models\User;
use App\Modules\Inventory\Models\InventoryRecallAlert;

class InventoryRecallAlertPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('inventory_recall_alerts.view');
    }

    public function view(User $user, InventoryRecallAlert $alert): bool
    {
        return $this->viewAny($user) && ($user->isMaster() || (int) session('current_unit_id') === (int) $alert->unit_id);
    }

    public function resolve(User $user, InventoryRecallAlert $alert): bool
    {
        return $user->hasPermission('inventory_recall_alerts.resolve') && ! $user->hasRole('auditor') && $this->view($user, $alert);
    }

    public function patientExposure(User $user, InventoryRecallAlert $alert): bool
    {
        return $user->hasPermission('inventory_recall_alerts.patient_exposure') && $this->view($user, $alert);
    }
}
