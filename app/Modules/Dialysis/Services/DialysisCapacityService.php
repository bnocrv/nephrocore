<?php

namespace App\Modules\Dialysis\Services;

use App\Modules\Dialysis\Enums\DialysisRoomStatus;
use App\Modules\Dialysis\Enums\DialysisStationStatus;
use App\Modules\Dialysis\Models\DialysisRoom;
use App\Modules\Dialysis\Models\DialysisSector;
use App\Modules\Dialysis\Models\DialysisStation;
use Illuminate\Support\Facades\Schema;

class DialysisCapacityService
{
    public function summary(): array
    {
        if (! Schema::hasTable('dialysis_stations')) {
            return ['sectors' => 0, 'rooms' => 0, 'operational_rooms' => 0, 'stations' => 0, 'available' => 0, 'maintenance' => 0, 'blocked' => 0, 'isolation' => 0, 'emergency' => 0, 'operational_rate' => 0];
        }

        $stations = DialysisStation::query()->forCurrentUnit();
        $total = (clone $stations)->active()->count();
        $available = (clone $stations)->available()->count();

        return [
            'sectors' => DialysisSector::query()->forCurrentUnit()->active()->count(),
            'rooms' => DialysisRoom::query()->forCurrentUnit()->active()->count(),
            'operational_rooms' => DialysisRoom::query()->forCurrentUnit()->operational()->count(),
            'stations' => $total,
            'available' => $available,
            'maintenance' => (clone $stations)->where('status', DialysisStationStatus::Maintenance->value)->count(),
            'blocked' => (clone $stations)->where('status', DialysisStationStatus::Blocked->value)->count(),
            'isolation' => (clone $stations)->active()->isolationCapable()->available()->count(),
            'emergency' => (clone $stations)->active()->where('emergency_capable', true)->available()->count(),
            'operational_rate' => $total > 0 ? round(($available / $total) * 100, 1) : 0,
        ];
    }

    public function refreshRoomCapacity(DialysisRoom $room): DialysisRoom
    {
        $room->forceFill(['capacity' => $room->stations()->active()->count()])->save();

        return $room->refresh();
    }

    public function roomIsUnavailable(DialysisRoom $room): bool
    {
        return ! $room->active || $room->status !== DialysisRoomStatus::Operational->value;
    }
}
