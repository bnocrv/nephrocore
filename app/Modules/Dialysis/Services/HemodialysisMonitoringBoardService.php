<?php

namespace App\Modules\Dialysis\Services;

use App\Modules\Dialysis\Enums\HemodialysisSessionStatus;
use App\Modules\Dialysis\Models\DialysisRoom;
use App\Modules\Dialysis\Models\HemodialysisMonitoringAlert;
use App\Modules\Dialysis\Models\HemodialysisSession;

class HemodialysisMonitoringBoardService
{
    public function summary(): array
    {
        return ['sessions' => HemodialysisSession::query()->forCurrentUnit()->where('status', HemodialysisSessionStatus::InProgress->value)->count(), 'open_alerts' => HemodialysisMonitoringAlert::query()->forCurrentUnit()->open()->count(), 'critical_alerts' => HemodialysisMonitoringAlert::query()->forCurrentUnit()->open()->critical()->count(), 'patients_attention' => HemodialysisMonitoringAlert::query()->forCurrentUnit()->open()->distinct('patient_id')->count('patient_id')];
    }

    public function rooms()
    {
        return DialysisRoom::query()->with(['stations.machine', 'stations.hemodialysisSessions' => fn ($q) => $q->with(['patient', 'machine', 'latestLiveSnapshot', 'openMonitoringAlerts'])->where('status', HemodialysisSessionStatus::InProgress->value)])->forCurrentUnit()->orderBy('sort_order')->get();
    }

    public function sessions()
    {
        return HemodialysisSession::query()->with(['patient', 'machine', 'station', 'latestLiveSnapshot', 'openMonitoringAlerts'])->forCurrentUnit()->where('status', HemodialysisSessionStatus::InProgress->value)->latest('started_at')->paginate(12);
    }
}
