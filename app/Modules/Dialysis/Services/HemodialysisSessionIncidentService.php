<?php

namespace App\Modules\Dialysis\Services;

use App\Models\User;
use App\Modules\Core\Services\NotificationService;
use App\Modules\Dialysis\Enums\DialysisMachineEventSeverity;
use App\Modules\Dialysis\Enums\DialysisMachineEventType;
use App\Modules\Dialysis\Enums\HemodialysisIncidentSeverity;
use App\Modules\Dialysis\Enums\HemodialysisIncidentStatus;
use App\Modules\Dialysis\Enums\HemodialysisIncidentType;
use App\Modules\Dialysis\Models\HemodialysisSession;
use App\Modules\Dialysis\Models\HemodialysisSessionIncident;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class HemodialysisSessionIncidentService
{
    public function __construct(private readonly HemodialysisSessionService $sessions, private readonly NotificationService $notifications, private readonly DialysisMachineEventService $machineEvents) {}

    public function create(HemodialysisSession $session, array $data, User $actor, ?Request $request = null): HemodialysisSessionIncident
    {
        return DB::transaction(function () use ($session, $data, $actor, $request): HemodialysisSessionIncident {
            $critical = ($data['severity'] ?? null) === HemodialysisIncidentSeverity::Critical->value;
            $requiresReview = $critical || (bool) ($data['requires_medical_review'] ?? false);
            $incident = HemodialysisSessionIncident::query()->create($data + ['unit_id' => $session->unit_id, 'patient_id' => $session->patient_id, 'hemodialysis_session_id' => $session->id, 'occurred_at' => $data['occurred_at'] ?? now(), 'status' => HemodialysisIncidentStatus::Open->value, 'requires_medical_review' => $requiresReview, 'created_by' => $actor->id, 'updated_by' => $actor->id]);
            $session->forceFill(['has_incident' => true, 'has_critical_event' => $session->has_critical_event || $critical, 'requires_medical_review' => $session->requires_medical_review || $requiresReview, 'updated_by' => $actor->id])->save();
            $this->sessions->audit('hemodialysis_incident.created', $session, [], $request);
            $this->sessions->timelineEvent($session, $critical ? 'Intercorrência crítica em sessão HD' : 'Intercorrência em sessão HD', $critical ? 'critical' : 'warning', $actor, $request);
            if (($data['incident_type'] ?? null) === HemodialysisIncidentType::MachineAlarm->value && $session->machine) {
                $this->machineEvents->create($session->machine, ['event_type' => DialysisMachineEventType::Failure->value, 'severity' => $critical ? DialysisMachineEventSeverity::Critical->value : DialysisMachineEventSeverity::Warning->value, 'title' => 'Alarme durante sessão HD', 'description' => $data['description'] ?? $data['title'], 'occurred_at' => $incident->occurred_at], $actor, $request);
                $this->notifications->notifyPermission('dialysis_machine_events.view', ['title' => 'Alarme de máquina em sessão HD', 'message' => $session->machine->display_name, 'category' => 'dialysis', 'severity' => $critical ? 'critical' : 'warning', 'unit_id' => $session->unit_id, 'metadata' => $this->sessions->meta($session) + ['incident_id' => $incident->id]]);
            }
            if ($critical || $requiresReview) {
                $this->notifications->notifyPermission('hemodialysis_incidents.review', ['title' => $critical ? 'Intercorrência crítica em HD' : 'Revisão médica solicitada', 'message' => $session->patient->display_name.' - '.$incident->title, 'category' => 'dialysis', 'severity' => $critical ? 'critical' : 'warning', 'unit_id' => $session->unit_id, 'metadata' => $this->sessions->meta($session) + ['incident_id' => $incident->id]]);
            }

            return $incident->refresh();
        });
    }

    public function resolve(HemodialysisSessionIncident $incident, array $data, User $actor, ?Request $request = null): HemodialysisSessionIncident
    {
        $incident->forceFill(['status' => HemodialysisIncidentStatus::Resolved->value, 'resolved_at' => now(), 'outcome' => $data['outcome'] ?? $incident->outcome, 'updated_by' => $actor->id])->save();
        $this->sessions->audit('hemodialysis_incident.resolved', $incident->session, [], $request);

        return $incident->refresh();
    }

    public function requestReview(HemodialysisSessionIncident $incident, User $actor, ?Request $request = null): HemodialysisSessionIncident
    {
        $incident->forceFill(['requires_medical_review' => true, 'status' => HemodialysisIncidentStatus::Referred->value, 'updated_by' => $actor->id])->save();
        $incident->session->forceFill(['requires_medical_review' => true, 'updated_by' => $actor->id])->save();
        $this->sessions->audit('hemodialysis_incident.review_requested', $incident->session, [], $request);
        $this->sessions->timelineEvent($incident->session, 'Revisão médica solicitada em sessão HD', 'warning', $actor, $request);
        $this->notifications->notifyPermission('hemodialysis_incidents.review', ['title' => 'Revisão médica solicitada', 'message' => $incident->session->patient->display_name.' - '.$incident->title, 'category' => 'dialysis', 'severity' => 'warning', 'unit_id' => $incident->unit_id, 'metadata' => $this->sessions->meta($incident->session) + ['incident_id' => $incident->id]]);

        return $incident->refresh();
    }
}
