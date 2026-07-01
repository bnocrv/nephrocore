<?php

namespace App\Modules\Dialysis\Services;

use App\Modules\Dialysis\Enums\HemodialysisOccurrenceStatus;
use App\Modules\Dialysis\Enums\HemodialysisOccurrenceType;
use App\Modules\Dialysis\Models\DialysisStation;
use App\Modules\Dialysis\Models\HemodialysisScheduleBlock;
use App\Modules\Dialysis\Models\HemodialysisScheduleOccurrence;
use App\Modules\Dialysis\Models\HemodialysisShift;
use Illuminate\Support\Carbon;

class HemodialysisScheduleCapacityService
{
    public function summary(string $date): array
    {
        $date = Carbon::parse($date)->toDateString();
        $stations = DialysisStation::query()->forCurrentUnit()->active()->count();

        return HemodialysisShift::query()->forCurrentUnit()->where('active', true)->orderBy('sort_order')->get()->map(function ($shift) use ($date, $stations) {
            $q = HemodialysisScheduleOccurrence::query()->forCurrentUnit()->whereDate('occurrence_date', $date)->where('shift_id', $shift->id)->whereNotIn('status', [HemodialysisOccurrenceStatus::Cancelled->value, HemodialysisOccurrenceStatus::Missed->value]);
            $occupied = (clone $q)->count();
            $blocks = HemodialysisScheduleBlock::query()->forCurrentUnit()->where('active', true)->where(fn ($b) => $b->whereNull('shift_id')->orWhere('shift_id', $shift->id))->whereDate('starts_at', '<=', $date)->whereDate('ends_at', '>=', $date)->count();
            $capacity = max(0, $stations - $blocks);

            return ['shift' => $shift, 'capacity' => $capacity, 'occupied' => $occupied, 'free' => max(0, $capacity - $occupied), 'blocks' => $blocks, 'extras' => (clone $q)->whereIn('occurrence_type', [HemodialysisOccurrenceType::Extra->value, HemodialysisOccurrenceType::Urgent->value])->count(), 'occupancy_rate' => $capacity ? round($occupied / $capacity * 100, 1) : 0];
        })->all();
    }
}
