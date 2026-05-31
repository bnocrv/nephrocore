<?php

namespace App\Modules\Dialysis\Services;

use App\Modules\Dialysis\Models\DialysisMachine;

class DialysisMachineSearchService
{
    public function machines(array $filters = [])
    {
        return DialysisMachine::query()->with(['room', 'station'])->forCurrentUnit()
            ->when($filters['search'] ?? null, fn ($q, $s) => $q->where(fn ($q) => $q->where('code', 'like', "%{$s}%")->orWhere('manufacturer', 'like', "%{$s}%")->orWhere('model', 'like', "%{$s}%")->orWhere('serial_number', 'like', "%{$s}%")))
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($filters['room_id'] ?? null, fn ($q, $room) => $q->where('room_id', $room))
            ->when($filters['station_id'] ?? null, fn ($q, $station) => $q->where('station_id', $station))
            ->when($filters['manufacturer'] ?? null, fn ($q, $m) => $q->where('manufacturer', $m))
            ->when($filters['maintenance_due'] ?? null, fn ($q) => $q->dueForMaintenance())
            ->when($filters['calibration_due'] ?? null, fn ($q) => $q->dueForCalibration())
            ->when($filters['tdms'] ?? null, fn ($q) => $q->supportsTdms())
            ->orderBy('code')->paginate(20)->withQueryString();
    }
}
