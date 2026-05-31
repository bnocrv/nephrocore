<?php

namespace App\Modules\Dialysis\Services;

use App\Modules\Dialysis\Enums\LiveSessionStatus;
use App\Modules\Dialysis\Enums\MonitoringAlertLevel;
use App\Modules\Dialysis\Models\HemodialysisSession;
use App\Modules\Dialysis\Models\HemodialysisSessionLiveSnapshot;
use App\Modules\Dialysis\Models\HemodialysisSessionMeasurement;

class HemodialysisLiveSnapshotService
{
    public function update(HemodialysisSession $session, ?HemodialysisSessionMeasurement $measurement = null): HemodialysisSessionLiveSnapshot
    {
        $measurement ??= $session->measurements()->latest('measured_at')->first();
        $open = $session->monitoringAlerts()->open();
        $active = (clone $open)->count();
        $critical = (clone $open)->where('alert_level', MonitoringAlertLevel::Critical->value)->count();
        $status = match (true) {
            $session->status === 'completed' => LiveSessionStatus::Completed->value,
            $critical > 0 => LiveSessionStatus::Critical->value,
            $active > 0 => LiveSessionStatus::Attention->value,
            ! $measurement => LiveSessionStatus::Waiting->value,
            default => LiveSessionStatus::Stable->value,
        };
        $elapsed = $session->started_at ? (int) $session->started_at->diffInMinutes(now()) : null;
        $duration = $session->sessionPrescription?->prescription_snapshot['session_duration_minutes'] ?? null;

        return HemodialysisSessionLiveSnapshot::query()->create(['unit_id' => $session->unit_id, 'patient_id' => $session->patient_id, 'hemodialysis_session_id' => $session->id, 'machine_id' => $session->machine_id, 'station_id' => $session->station_id, 'snapshot_at' => now(), 'status' => $status, 'elapsed_minutes' => $elapsed, 'remaining_minutes' => $duration && $elapsed !== null ? max(0, (int) $duration - $elapsed) : null, 'systolic_bp' => $measurement?->systolic_bp, 'diastolic_bp' => $measurement?->diastolic_bp, 'heart_rate' => $measurement?->heart_rate, 'temperature' => $measurement?->temperature, 'glucose' => $measurement?->glucose, 'blood_flow_rate' => $measurement?->blood_flow_rate, 'dialysate_flow_rate' => $measurement?->dialysate_flow_rate, 'venous_pressure' => $measurement?->venous_pressure, 'arterial_pressure' => $measurement?->arterial_pressure, 'transmembrane_pressure' => $measurement?->transmembrane_pressure, 'conductivity' => $measurement?->conductivity, 'ultrafiltration_volume' => $measurement?->ultrafiltration_volume, 'ultrafiltration_rate' => $measurement?->metadata['ultrafiltration_rate'] ?? null, 'active_alerts_count' => $active, 'critical_alerts_count' => $critical, 'last_alert_at' => $session->monitoringAlerts()->latest('triggered_at')->value('triggered_at')]);
    }
}
