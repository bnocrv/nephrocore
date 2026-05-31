<?php

namespace App\Modules\Dialysis\Services;

use App\Modules\Dialysis\Models\DialysisRoom;
use App\Modules\Dialysis\Models\DialysisSector;
use App\Modules\Dialysis\Models\DialysisStation;

class DialysisFacilitySearchService
{
    public function sectors(array $filters = [])
    {
        return DialysisSector::query()->withCount(['rooms', 'stations'])->forCurrentUnit()
            ->when($filters['search'] ?? null, fn ($query, string $search) => $query->where(fn ($query) => $query->where('name', 'like', "%{$search}%")->orWhere('code', 'like', "%{$search}%")))
            ->when($filters['sector_type'] ?? null, fn ($query, string $type) => $query->where('sector_type', $type))
            ->orderBy('sort_order')->orderBy('name')->paginate(15)->withQueryString();
    }

    public function rooms(array $filters = [])
    {
        return DialysisRoom::query()->with(['sector'])->withCount('stations')->forCurrentUnit()
            ->when($filters['search'] ?? null, fn ($query, string $search) => $query->where(fn ($query) => $query->where('name', 'like', "%{$search}%")->orWhere('code', 'like', "%{$search}%")))
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->when($filters['room_type'] ?? null, fn ($query, string $type) => $query->where('room_type', $type))
            ->orderBy('sort_order')->orderBy('name')->paginate(15)->withQueryString();
    }

    public function stations(array $filters = [])
    {
        return DialysisStation::query()->with(['room', 'sector'])->forCurrentUnit()
            ->when($filters['search'] ?? null, fn ($query, string $search) => $query->where(fn ($query) => $query->where('name', 'like', "%{$search}%")->orWhere('code', 'like', "%{$search}%")))
            ->when($filters['room_id'] ?? null, fn ($query, int|string $roomId) => $query->where('room_id', $roomId))
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->when($filters['available'] ?? null, fn ($query) => $query->available())
            ->orderBy('room_id')->orderBy('station_number')->paginate(20)->withQueryString();
    }
}
