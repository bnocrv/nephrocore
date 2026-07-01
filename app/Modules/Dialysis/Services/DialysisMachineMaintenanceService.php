<?php

namespace App\Modules\Dialysis\Services;

use App\Modules\Dialysis\Enums\DialysisMachineStatus;
use App\Modules\Dialysis\Models\DialysisMachine;
use App\Modules\Dialysis\Models\DialysisMachineEvent;

class DialysisMachineMaintenanceService
{
    public function summary(): array
    {
        $base = DialysisMachine::query()->forCurrentUnit();

        return [
            'total' => (clone $base)->active()->count(),
            'available' => (clone $base)->available()->count(),
            'blocked' => (clone $base)->blocked()->count(),
            'maintenance_due' => (clone $base)->dueForMaintenance()->count(),
            'calibration_due' => (clone $base)->dueForCalibration()->count(),
            'tdms' => (clone $base)->supportsTdms()->count(),
            'critical_events' => DialysisMachineEvent::query()->forCurrentUnit()->where('severity', 'critical')->whereIn('status', ['open', 'in_progress'])->count(),
        ];
    }

    public function upcoming(): array
    {
        return [
            'maintenance_due' => DialysisMachine::query()->with(['room', 'station'])->forCurrentUnit()->dueForMaintenance()->orderBy('next_preventive_maintenance_at')->get(),
            'calibration_due' => DialysisMachine::query()->with(['room', 'station'])->forCurrentUnit()->dueForCalibration()->orderBy('next_calibration_at')->get(),
            'upcoming_maintenance' => DialysisMachine::query()->with(['room', 'station'])->forCurrentUnit()->whereBetween('next_preventive_maintenance_at', [now(), now()->addDays(30)])->orderBy('next_preventive_maintenance_at')->get(),
            'critical_machines' => DialysisMachine::query()
                ->with(['room', 'station'])
                ->forCurrentUnit()
                ->where(function ($query): void {
                    $query->where('blocked', true)
                        ->orWhere('status', DialysisMachineStatus::Blocked->value)
                        ->orWhereIn('status', [
                            DialysisMachineStatus::Maintenance->value,
                            DialysisMachineStatus::Calibration->value,
                            DialysisMachineStatus::Disinfection->value,
                        ]);
                })
                ->get(),
            'open_events' => DialysisMachineEvent::query()->with('machine')->forCurrentUnit()->whereIn('status', ['open', 'in_progress'])->latest('occurred_at')->get(),
            'costs' => DialysisMachineEvent::query()->forCurrentUnit()->sum('cost'),
        ];
    }
}
