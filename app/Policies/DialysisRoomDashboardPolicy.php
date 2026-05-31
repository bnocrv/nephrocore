<?php

namespace App\Policies;

use App\Models\User;
use App\Modules\Dialysis\Models\DialysisStation;
use App\Modules\Dialysis\Models\HemodialysisSession;

class DialysisRoomDashboardPolicy
{
    public function view(User $user): bool
    {
        return $user->hasPermission('dialysis_room_dashboard.view');
    }

    public function liveData(User $user): bool
    {
        return $user->hasPermission('dialysis_room_dashboard.live_data');
    }

    public function station(User $user, DialysisStation $station): bool
    {
        return $this->view($user) && $this->sameUnit($station->unit_id);
    }

    public function quickView(User $user, HemodialysisSession $session): bool
    {
        return $this->liveData($user) && $this->sameUnit($session->unit_id);
    }

    public function quickActions(User $user, HemodialysisSession|DialysisStation|null $model = null): bool
    {
        return $user->hasPermission('dialysis_room_dashboard.quick_actions')
            && ! $user->hasRole('auditor')
            && (! $model || $this->sameUnit($model->unit_id));
    }

    public function medicalView(User $user, ?HemodialysisSession $session = null): bool
    {
        return $user->hasPermission('dialysis_room_dashboard.medical_view')
            && (! $session || $this->sameUnit($session->unit_id));
    }

    public function nursingView(User $user, ?HemodialysisSession $session = null): bool
    {
        return $user->hasPermission('dialysis_room_dashboard.nursing_view')
            && (! $session || $this->sameUnit($session->unit_id));
    }

    private function sameUnit(int $unitId): bool
    {
        return ! session('current_unit_id') || (int) session('current_unit_id') === $unitId;
    }
}
