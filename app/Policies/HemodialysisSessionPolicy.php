<?php

namespace App\Policies;

use App\Models\User;
use App\Modules\Dialysis\Models\HemodialysisSession;

class HemodialysisSessionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('hemodialysis_sessions.view');
    }

    public function view(User $user, HemodialysisSession $session): bool
    {
        return $user->hasPermission('hemodialysis_sessions.view') && $this->sameUnit($session->unit_id);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('hemodialysis_sessions.create') && ! $user->hasRole('auditor');
    }

    public function update(User $user, HemodialysisSession $session): bool
    {
        return $user->hasPermission('hemodialysis_sessions.update') && ! $user->hasRole('auditor') && $this->sameUnit($session->unit_id);
    }

    public function start(User $user, HemodialysisSession $session): bool
    {
        return $user->hasPermission('hemodialysis_sessions.start') && ! $user->hasRole('auditor') && $this->sameUnit($session->unit_id);
    }

    public function end(User $user, HemodialysisSession $session): bool
    {
        return $user->hasPermission('hemodialysis_sessions.end') && ! $user->hasRole('auditor') && $this->sameUnit($session->unit_id);
    }

    public function cancel(User $user, HemodialysisSession $session): bool
    {
        return $user->hasPermission('hemodialysis_sessions.cancel') && ! $user->hasRole('auditor') && $this->sameUnit($session->unit_id);
    }

    public function monitoring(User $user, HemodialysisSession $session): bool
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
