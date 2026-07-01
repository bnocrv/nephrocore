<?php

namespace App\Policies;

use App\Models\User;
use App\Modules\Dialysis\Models\HemodialysisMonitoringAlert;

class HemodialysisMonitoringAlertPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('hemodialysis_alerts.view');
    }

    public function view(User $user, HemodialysisMonitoringAlert $alert): bool
    {
        return $user->hasPermission('hemodialysis_alerts.view') && $this->sameUnit($alert->unit_id);
    }

    public function acknowledge(User $user, HemodialysisMonitoringAlert $alert): bool
    {
        return $user->hasPermission('hemodialysis_alerts.acknowledge') && ! $user->hasRole('auditor') && $this->sameUnit($alert->unit_id);
    }

    public function resolve(User $user, HemodialysisMonitoringAlert $alert): bool
    {
        return $user->hasPermission('hemodialysis_alerts.resolve') && ! $user->hasRole('auditor') && $this->sameUnit($alert->unit_id);
    }

    public function dismiss(User $user, HemodialysisMonitoringAlert $alert): bool
    {
        return $user->hasPermission('hemodialysis_alerts.dismiss') && ! $user->hasRole('auditor') && $this->sameUnit($alert->unit_id);
    }

    private function sameUnit(int $unitId): bool
    {
        return ! session('current_unit_id') || (int) session('current_unit_id') === $unitId;
    }
}
