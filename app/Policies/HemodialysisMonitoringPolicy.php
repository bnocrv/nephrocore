<?php

namespace App\Policies;

use App\Models\User;
use App\Modules\Dialysis\Models\HemodialysisSession;

class HemodialysisMonitoringPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('hemodialysis_monitoring.view');
    }

    public function board(User $user): bool
    {
        return $user->hasPermission('hemodialysis_monitoring.board');
    }

    public function view(User $user, HemodialysisSession $session): bool
    {
        return $user->hasPermission('hemodialysis_monitoring.view') && $this->sameUnit($session->unit_id);
    }

    public function simulate(User $user, HemodialysisSession $session): bool
    {
        return $user->hasPermission('hemodialysis_monitoring.simulate') && ! $user->hasRole('auditor') && $this->sameUnit($session->unit_id) && ($user->isMaster() || $user->hasRole('administrator') || app()->environment('local', 'testing'));
    }

    private function sameUnit(int $unitId): bool
    {
        return ! session('current_unit_id') || (int) session('current_unit_id') === $unitId;
    }
}
