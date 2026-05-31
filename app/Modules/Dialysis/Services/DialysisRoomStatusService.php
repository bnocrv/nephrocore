<?php

namespace App\Modules\Dialysis\Services;

use App\Modules\Dialysis\Enums\DialysisMachineStatus;
use App\Modules\Dialysis\Enums\DialysisStationCompositeStatus;
use App\Modules\Dialysis\Enums\DialysisStationStatus;
use App\Modules\Dialysis\Enums\HemodialysisIncidentSeverity;
use App\Modules\Dialysis\Enums\HemodialysisIncidentStatus;
use App\Modules\Dialysis\Enums\HemodialysisSessionStatus;
use App\Modules\Dialysis\Enums\MonitoringAlertLevel;
use App\Modules\Dialysis\Models\DialysisMachine;
use App\Modules\Dialysis\Models\DialysisStation;
use App\Modules\Dialysis\Models\HemodialysisSession;
use Illuminate\Support\Collection;

class DialysisRoomStatusService
{
    public function compositeStatus(
        DialysisStation $station,
        ?DialysisMachine $machine = null,
        ?HemodialysisSession $session = null,
        ?Collection $alerts = null,
        ?Collection $criticalEvents = null,
    ): DialysisStationCompositeStatus {
        if (! $station->active || $station->status === DialysisStationStatus::Inactive->value) {
            return DialysisStationCompositeStatus::Offline;
        }

        if ($machine && ($machine->blocked || $machine->status === DialysisMachineStatus::Blocked->value)) {
            return DialysisStationCompositeStatus::Blocked;
        }

        if ($station->status === DialysisStationStatus::Blocked->value) {
            return DialysisStationCompositeStatus::Blocked;
        }

        if ($station->status === DialysisStationStatus::Maintenance->value || $this->machineInMaintenance($machine)) {
            return DialysisStationCompositeStatus::Maintenance;
        }

        if ($this->hasOpenCriticalEvent($session, $criticalEvents)) {
            return DialysisStationCompositeStatus::Critical;
        }

        if ($alerts?->contains(fn ($alert): bool => $alert->alert_level === MonitoringAlertLevel::Critical->value)) {
            return DialysisStationCompositeStatus::Critical;
        }

        if ($alerts?->contains(fn ($alert): bool => $alert->alert_level === MonitoringAlertLevel::Warning->value)) {
            return DialysisStationCompositeStatus::Attention;
        }

        return match ($session?->status) {
            HemodialysisSessionStatus::InProgress->value, HemodialysisSessionStatus::Paused->value => DialysisStationCompositeStatus::InSession,
            HemodialysisSessionStatus::Waiting->value, HemodialysisSessionStatus::Scheduled->value => DialysisStationCompositeStatus::WaitingPatient,
            HemodialysisSessionStatus::Completed->value, HemodialysisSessionStatus::Interrupted->value => DialysisStationCompositeStatus::Completed,
            default => DialysisStationCompositeStatus::Available,
        };
    }

    private function machineInMaintenance(?DialysisMachine $machine): bool
    {
        return $machine && in_array($machine->status, [
            DialysisMachineStatus::Maintenance->value,
            DialysisMachineStatus::Calibration->value,
            DialysisMachineStatus::Disinfection->value,
        ], true);
    }

    private function hasOpenCriticalEvent(?HemodialysisSession $session, ?Collection $criticalEvents): bool
    {
        if (! $session) {
            return false;
        }

        if ($session->has_critical_event || $session->requires_medical_review) {
            return true;
        }

        return $criticalEvents?->contains(fn ($incident): bool => $incident->severity === HemodialysisIncidentSeverity::Critical->value
            && in_array($incident->status, [HemodialysisIncidentStatus::Open->value, HemodialysisIncidentStatus::Monitoring->value, HemodialysisIncidentStatus::Referred->value], true)
        ) ?? false;
    }
}
