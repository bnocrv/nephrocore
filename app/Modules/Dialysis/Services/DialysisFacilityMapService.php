<?php

namespace App\Modules\Dialysis\Services;

use App\Modules\Dialysis\Models\DialysisRoom;
use App\Modules\Dialysis\Models\DialysisStation;
use Illuminate\Support\Collection;

class DialysisFacilityMapService
{
    public function map(?int $roomId = null): Collection
    {
        return DialysisRoom::query()
            ->with(['sector', 'stations' => fn ($query) => $query->with('machine')->orderBy('position_y')->orderBy('position_x')->orderBy('station_number')])
            ->forCurrentUnit()
            ->when($roomId, fn ($query) => $query->whereKey($roomId))
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->map(fn (DialysisRoom $room): array => [
                'room' => $room,
                'stations' => $this->stations($room->stations),
                'capacity' => [
                    'total' => $room->stations->where('active', true)->count(),
                    'available' => $room->stations->where('available', true)->where('active', true)->count(),
                    'isolation' => $room->stations->where('isolation_capable', true)->where('available', true)->count(),
                    'emergency' => $room->stations->where('emergency_capable', true)->where('available', true)->count(),
                ],
            ]);
    }

    private function stations(Collection $stations): Collection
    {
        return $stations->groupBy(fn (DialysisStation $station): string => $station->row_label ?: 'A')
            ->map(fn (Collection $row): Collection => $row->sortBy([['column_label', 'asc'], ['station_number', 'asc']])->values());
    }
}
