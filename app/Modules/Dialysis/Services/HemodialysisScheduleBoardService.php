<?php

namespace App\Modules\Dialysis\Services;

use App\Modules\Dialysis\Models\DialysisRoom;
use App\Modules\Dialysis\Models\HemodialysisScheduleBlock;
use App\Modules\Dialysis\Models\HemodialysisScheduleOccurrence;
use App\Modules\Dialysis\Models\HemodialysisShift;
use Illuminate\Support\Carbon;

class HemodialysisScheduleBoardService
{
    public function __construct(private readonly HemodialysisScheduleCapacityService $capacity) {}

    public function board(string $date): array
    {
        $date = Carbon::parse($date)->toDateString();

        return ['date' => $date, 'shifts' => HemodialysisShift::query()->forCurrentUnit()->where('active', true)->orderBy('sort_order')->get(), 'rooms' => DialysisRoom::query()->with('stations.machine')->forCurrentUnit()->where('active', true)->orderBy('sort_order')->get(), 'occurrences' => HemodialysisScheduleOccurrence::query()->with(['patient', 'shift', 'room', 'station', 'machine', 'session', 'prescription'])->forCurrentUnit()->whereDate('occurrence_date', $date)->get()->groupBy(fn ($o) => $o->shift_id.'-'.$o->station_id), 'blocks' => HemodialysisScheduleBlock::query()->forCurrentUnit()->where('active', true)->whereDate('starts_at', '<=', $date)->whereDate('ends_at', '>=', $date)->get(), 'capacity' => $this->capacity->summary($date)];
    }
}
