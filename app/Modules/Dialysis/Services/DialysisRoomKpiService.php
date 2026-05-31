<?php

namespace App\Modules\Dialysis\Services;

use App\Modules\Dialysis\Enums\DialysisMachineStatus;
use App\Modules\Dialysis\Enums\HemodialysisIncidentStatus;
use App\Modules\Dialysis\Enums\HemodialysisSessionStatus;
use App\Modules\Dialysis\Models\DialysisMachine;
use App\Modules\Dialysis\Models\DialysisStation;
use App\Modules\Dialysis\Models\HemodialysisMonitoringAlert;
use App\Modules\Dialysis\Models\HemodialysisSession;
use App\Modules\Dialysis\Models\HemodialysisSessionIncident;
use Illuminate\Support\Carbon;

class DialysisRoomKpiService
{
    public function kpis(array $filters): array
    {
        $date = Carbon::parse($filters['date'] ?? today())->toDateString();
        $roomId = $filters['room_id'] ?? null;
        $shift = $filters['shift'] ?? null;

        $stations = DialysisStation::query()->forCurrentUnit()->active()->when($roomId, fn ($q) => $q->where('room_id', $roomId));
        $totalStations = (clone $stations)->count();
        $sessions = HemodialysisSession::query()->forCurrentUnit()->whereDate('session_date', $date)->when($roomId, fn ($q) => $q->where('room_id', $roomId))->when($shift, fn ($q) => $q->where('shift', $shift));
        $inProgress = (clone $sessions)->where('status', HemodialysisSessionStatus::InProgress->value)->count();
        $completed = (clone $sessions)->where('status', HemodialysisSessionStatus::Completed->value)->count();
        $alerts = HemodialysisMonitoringAlert::query()->forCurrentUnit()->open()->when($roomId, fn ($q) => $q->whereHas('station', fn ($station) => $station->where('room_id', $roomId)));
        $criticalEvents = HemodialysisSessionIncident::query()->forCurrentUnit()->whereIn('status', [HemodialysisIncidentStatus::Open->value, HemodialysisIncidentStatus::Monitoring->value, HemodialysisIncidentStatus::Referred->value])->whereHas('session', fn ($q) => $q->whereDate('session_date', $date)->when($roomId, fn ($q) => $q->where('room_id', $roomId))->when($shift, fn ($q) => $q->where('shift', $shift)));

        return [
            'occupancy' => ['label' => 'Ocupação atual', 'value' => $totalStations > 0 ? round(($inProgress / $totalStations) * 100) . '%' : '0%', 'raw' => $totalStations > 0 ? round(($inProgress / $totalStations) * 100, 1) : 0],
            'sessions_in_progress' => ['label' => 'Sessões em andamento', 'value' => $inProgress, 'raw' => $inProgress],
            'free_stations' => ['label' => 'Cadeiras livres', 'value' => max(0, $totalStations - $inProgress), 'raw' => max(0, $totalStations - $inProgress)],
            'machines_in_use' => ['label' => 'Máquinas em uso', 'value' => DialysisMachine::query()->forCurrentUnit()->when($roomId, fn ($q) => $q->where('room_id', $roomId))->where('status', DialysisMachineStatus::InUse->value)->count(), 'raw' => null],
            'active_alerts' => ['label' => 'Alertas ativos', 'value' => (clone $alerts)->count(), 'raw' => (clone $alerts)->count()],
            'critical_events' => ['label' => 'Eventos críticos', 'value' => (clone $criticalEvents)->count(), 'raw' => (clone $criticalEvents)->count()],
            'pending_medical_reviews' => ['label' => 'Revisões médicas pendentes', 'value' => (clone $sessions)->where('requires_medical_review', true)->count(), 'raw' => null],
            'completed_in_shift' => ['label' => 'Finalizadas no turno', 'value' => $completed, 'raw' => $completed],
        ];
    }
}
