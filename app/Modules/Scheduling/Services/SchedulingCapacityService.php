<?php

namespace App\Modules\Scheduling\Services;

use App\Modules\Dialysis\Models\DialysisStation;
use App\Modules\Dialysis\Models\HemodialysisScheduleOccurrence;

class SchedulingCapacityService
{
    public function unitCapacity(int $unitId, ?int $roomId = null, ?string $date = null): array
    {
        $total = DialysisStation::query()->where('unit_id', $unitId)->when($roomId, fn ($query) => $query->where('room_id', $roomId))->active()->count();
        $occupied = HemodialysisScheduleOccurrence::query()->where('unit_id', $unitId)->when($roomId, fn ($query) => $query->where('room_id', $roomId))->when($date, fn ($query) => $query->whereDate('occurrence_date', $date))->count();

        return ['total' => $total, 'occupied' => $occupied, 'available' => max(0, $total - $occupied), 'occupancy_rate' => $total > 0 ? round(($occupied / $total) * 100, 1) : 0.0];
    }
}
