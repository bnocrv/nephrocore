<?php

namespace App\Policies;

use App\Models\User;
use App\Modules\Dialysis\Models\HemodialysisSession;
use App\Modules\Dialysis\Models\HemodialysisSessionIncident;

class HemodialysisSessionIncidentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('hemodialysis_sessions.view');
    }

    public function view(User $user, HemodialysisSessionIncident $incident): bool
    {
        return $user->hasPermission('hemodialysis_sessions.view') && $this->sameUnit($incident->unit_id);
    }

    public function create(User $user, HemodialysisSession $session): bool
    {
        return $user->hasPermission('hemodialysis_incidents.create') && ! $user->hasRole('auditor') && $this->sameUnit($session->unit_id);
    }

    public function resolve(User $user, HemodialysisSessionIncident $incident): bool
    {
        return $user->hasPermission('hemodialysis_incidents.resolve') && ! $user->hasRole('auditor') && $this->sameUnit($incident->unit_id);
    }

    public function review(User $user, HemodialysisSessionIncident $incident): bool
    {
        return $user->hasPermission('hemodialysis_incidents.review') && ! $user->hasRole('auditor') && $this->sameUnit($incident->unit_id);
    }

    private function sameUnit(int $unitId): bool
    {
        return ! session('current_unit_id') || (int) session('current_unit_id') === $unitId;
    }
}
