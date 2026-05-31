<?php

namespace App\Modules\Operations\Services;

use App\Models\User;
use App\Modules\Dialysis\Enums\DialysisMachineStatus;
use App\Modules\Dialysis\Enums\HemodialysisSessionStatus;
use App\Modules\Dialysis\Models\DialysisMachine;
use App\Modules\Dialysis\Models\DialysisRoom;
use App\Modules\Dialysis\Models\DialysisStation;
use App\Modules\Dialysis\Models\HemodialysisSession;

class OperationalUnitSnapshotService
{
    use OperationalPanelQuerySupport;

    public function snapshot(User $user, ?int $unitId = null): array
    {
        $unitId ??= $this->currentUnitId($user);
        $rooms = $this->rooms($unitId);
        $stations = $this->stations($unitId);
        $machines = $this->machines($unitId);
        $sessions = $this->sessions($unitId);
        $occupiedStations = $sessions['occupied_stations'];
        $totalStations = $stations['total'];

        return [
            'unit_id' => $unitId,
            'unit_name' => $this->unitName($unitId),
            'rooms' => $rooms,
            'stations' => $stations + [
                'occupied' => $occupiedStations,
                'occupancy_percent' => $totalStations > 0 ? (int) round(($occupiedStations / $totalStations) * 100) : 0,
            ],
            'machines' => $machines,
            'hd_sessions' => $sessions,
            'tdms' => [
                'supported' => $machines['tdms_supported'],
                'ready_percent' => $machines['total'] > 0 ? (int) round(($machines['tdms_supported'] / $machines['total']) * 100) : 0,
                'status' => $machines['tdms_supported'] > 0 ? 'prepared' : 'not_configured',
            ],
            'generated_at' => now()->toIso8601String(),
        ];
    }

    private function rooms(?int $unitId): array
    {
        if (! $this->tableReady('dialysis_rooms')) {
            return ['total' => 0, 'operational' => 0, 'inactive' => 0];
        }

        $query = $this->forUnit(DialysisRoom::query(), $unitId);

        return [
            'total' => (clone $query)->count(),
            'operational' => (clone $query)->where('active', true)->where('status', 'operational')->count(),
            'inactive' => (clone $query)->where(fn ($q) => $q->where('active', false)->orWhere('status', 'inactive'))->count(),
        ];
    }

    private function stations(?int $unitId): array
    {
        if (! $this->tableReady('dialysis_stations')) {
            return ['total' => 0, 'available' => 0, 'blocked' => 0, 'maintenance' => 0];
        }

        $query = $this->forUnit(DialysisStation::query(), $unitId);

        return [
            'total' => (clone $query)->where('active', true)->count(),
            'available' => (clone $query)->where('active', true)->where('available', true)->where('status', 'available')->count(),
            'blocked' => (clone $query)->whereIn('status', ['blocked', 'inactive'])->count(),
            'maintenance' => (clone $query)->where('status', 'maintenance')->count(),
        ];
    }

    private function machines(?int $unitId): array
    {
        if (! $this->tableReady('dialysis_machines')) {
            return ['total' => 0, 'available' => 0, 'in_use' => 0, 'blocked' => 0, 'maintenance' => 0, 'tdms_supported' => 0];
        }

        $query = $this->forUnit(DialysisMachine::query(), $unitId);

        return [
            'total' => (clone $query)->where('active', true)->count(),
            'available' => (clone $query)->where('active', true)->where('available', true)->where('blocked', false)->count(),
            'in_use' => (clone $query)->where('status', DialysisMachineStatus::InUse->value)->count(),
            'blocked' => (clone $query)->where(fn ($q) => $q->where('blocked', true)->orWhere('status', DialysisMachineStatus::Blocked->value))->count(),
            'maintenance' => (clone $query)->whereIn('status', [DialysisMachineStatus::Maintenance->value, DialysisMachineStatus::Calibration->value, DialysisMachineStatus::Disinfection->value])->count(),
            'tdms_supported' => (clone $query)->where('active', true)->where('supports_tdms', true)->count(),
        ];
    }

    private function sessions(?int $unitId): array
    {
        if (! $this->tableReady('hemodialysis_sessions')) {
            return ['today' => 0, 'waiting' => 0, 'in_progress' => 0, 'paused' => 0, 'completed' => 0, 'occupied_stations' => 0];
        }

        $query = $this->forUnit(HemodialysisSession::query(), $unitId)->whereDate('session_date', today());

        return [
            'today' => (clone $query)->count(),
            'waiting' => (clone $query)->whereIn('status', [HemodialysisSessionStatus::Scheduled->value, HemodialysisSessionStatus::Waiting->value])->count(),
            'in_progress' => (clone $query)->where('status', HemodialysisSessionStatus::InProgress->value)->count(),
            'paused' => (clone $query)->where('status', HemodialysisSessionStatus::Paused->value)->count(),
            'completed' => (clone $query)->where('status', HemodialysisSessionStatus::Completed->value)->count(),
            'occupied_stations' => (clone $query)->where('status', HemodialysisSessionStatus::InProgress->value)->whereNotNull('station_id')->distinct('station_id')->count('station_id'),
        ];
    }
}
