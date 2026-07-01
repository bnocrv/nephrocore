<?php

namespace App\Modules\Dialysis\Services;

use App\Models\User;
use App\Modules\Clinical\Services\PatientTimelineService;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Core\Services\NotificationService;
use App\Modules\Dialysis\Enums\MonitoringAlertLevel;
use App\Modules\Dialysis\Enums\MonitoringAlertStatus;
use App\Modules\Dialysis\Models\HemodialysisMonitoringAlert;
use App\Modules\Dialysis\Models\HemodialysisSession;
use App\Modules\Dialysis\Models\HemodialysisSessionMeasurement;
use Illuminate\Http\Request;

class HemodialysisAlertService
{
    public function __construct(private readonly AuditLogger $audit, private readonly NotificationService $notifications, private readonly PatientTimelineService $timeline) {}

    public function create(HemodialysisSession $session, array $data, ?HemodialysisSessionMeasurement $measurement, User $actor, ?Request $request = null): HemodialysisMonitoringAlert
    {
        $alert = HemodialysisMonitoringAlert::query()->create($data + ['unit_id' => $session->unit_id, 'patient_id' => $session->patient_id, 'hemodialysis_session_id' => $session->id, 'machine_id' => $session->machine_id, 'station_id' => $session->station_id, 'measurement_id' => $measurement?->id, 'source' => $measurement?->source ?: 'manual', 'triggered_at' => now(), 'status' => MonitoringAlertStatus::Open->value, 'requires_action' => ($data['alert_level'] ?? null) !== MonitoringAlertLevel::Info->value, 'created_by' => $actor->id, 'updated_by' => $actor->id]);
        $this->audit->warning('hemodialysis_monitoring.alert_created', $alert, $this->meta($alert), $request);

        if ($alert->is_critical) {
            $session->forceFill(['has_critical_event' => true, 'requires_medical_review' => true, 'updated_by' => $actor->id])->save();
            $this->timeline->automatic($session->patient, ['event_type' => 'dialysis_preparation', 'category' => 'medical_record', 'title' => 'Alerta crítico de monitoramento HD', 'summary' => $alert->title, 'severity' => 'critical', 'visibility' => 'restricted', 'is_important' => true, 'metadata' => $this->meta($alert)], $actor, $alert, $request);
            $this->notifications->notifyPermission('hemodialysis_alerts.resolve', ['title' => 'Alerta crítico no monitoramento HD', 'message' => $session->patient->display_name.' - '.$alert->title, 'category' => 'dialysis', 'severity' => 'critical', 'unit_id' => $session->unit_id, 'metadata' => $this->meta($alert)]);
        }

        return $alert->refresh();
    }

    public function acknowledge(HemodialysisMonitoringAlert $alert, User $actor, ?Request $request = null): HemodialysisMonitoringAlert
    {
        $alert->forceFill(['status' => MonitoringAlertStatus::Acknowledged->value, 'acknowledged_at' => now(), 'acknowledged_by' => $actor->id, 'updated_by' => $actor->id])->save();
        $this->audit->success('hemodialysis_monitoring.alert_acknowledged', $alert, $this->meta($alert), $request);

        return $alert->refresh();
    }

    public function resolve(HemodialysisMonitoringAlert $alert, string $action, User $actor, ?Request $request = null): HemodialysisMonitoringAlert
    {
        $alert->forceFill(['status' => MonitoringAlertStatus::Resolved->value, 'resolved_at' => now(), 'resolved_by' => $actor->id, 'action_taken' => $action, 'updated_by' => $actor->id])->save();
        $this->audit->success('hemodialysis_monitoring.alert_resolved', $alert, $this->meta($alert), $request);
        if ($alert->is_critical) {
            $this->timeline->automatic($alert->patient, ['event_type' => 'dialysis_preparation', 'category' => 'medical_record', 'title' => 'Alerta crítico HD resolvido', 'summary' => $alert->title, 'severity' => 'info', 'visibility' => 'restricted', 'metadata' => $this->meta($alert)], $actor, $alert, $request);
        }

        return $alert->refresh();
    }

    public function dismiss(HemodialysisMonitoringAlert $alert, User $actor, ?Request $request = null): HemodialysisMonitoringAlert
    {
        $alert->forceFill(['status' => MonitoringAlertStatus::Dismissed->value, 'resolved_at' => now(), 'resolved_by' => $actor->id, 'updated_by' => $actor->id])->save();
        $this->audit->success('hemodialysis_monitoring.alert_dismissed', $alert, $this->meta($alert), $request);

        return $alert->refresh();
    }

    public function meta(HemodialysisMonitoringAlert $alert): array
    {
        return ['alert_id' => $alert->id, 'session_id' => $alert->hemodialysis_session_id, 'patient_id' => $alert->patient_id, 'unit_id' => $alert->unit_id, 'machine_id' => $alert->machine_id, 'station_id' => $alert->station_id, 'alert_level' => $alert->alert_level, 'source' => $alert->source];
    }
}
