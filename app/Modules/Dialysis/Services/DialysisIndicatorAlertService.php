<?php

namespace App\Modules\Dialysis\Services;

use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Core\Services\NotificationService;
use App\Modules\Dialysis\Enums\DialysisAdequacyStatus;
use App\Modules\Dialysis\Enums\HemodialysisIncidentSeverity;
use App\Modules\Dialysis\Enums\HemodialysisIncidentStatus;
use App\Modules\Dialysis\Enums\HemodialysisIncidentType;
use App\Modules\Dialysis\Models\DialysisSessionIndicator;
use App\Modules\Dialysis\Models\HemodialysisSessionIncident;
use App\Modules\Dialysis\Models\PatientDialysisTrend;

class DialysisIndicatorAlertService
{
    public function __construct(private readonly NotificationService $notifications, private readonly AuditLogger $audit) {}

    public function analyze(DialysisSessionIndicator $indicator): void
    {
        $session = $indicator->session()->with('patient')->first();
        if (! $session) {
            return;
        }

        $severe = ((float) $indicator->ktv_daugirdas > 0 && (float) $indicator->ktv_daugirdas < 0.8)
            || ((float) $indicator->urr_percent > 0 && (float) $indicator->urr_percent < 50)
            || ($indicator->uf_rate_ml_h && $indicator->post_weight_kg && ((float) $indicator->uf_rate_ml_h / (float) $indicator->post_weight_kg) > 13);

        if ($severe) {
            $this->createCriticalIncident($indicator, 'Inadequação dialítica grave detectada.');
        }

        if ($indicator->overall_adequacy_status === DialysisAdequacyStatus::Inadequate->value) {
            $this->notifyDoctor($indicator, 'Inadequação dialítica detectada', 'warning');
        }
    }

    public function analyzeTrend(PatientDialysisTrend $trend): void
    {
        if (! $trend->clinical_alert) {
            return;
        }

        $this->notifications->notifyPermission('dialysis_indicators.view_trends', [
            'title' => 'Tendência dialítica desfavorável',
            'message' => ($trend->patient?->display_name ?? 'Paciente').' - '.$trend->display_risk,
            'category' => 'dialysis',
            'severity' => $trend->risk_level === 'critical' ? 'critical' : 'warning',
            'unit_id' => $trend->unit_id,
            'metadata' => ['patient_id' => $trend->patient_id, 'period_type' => $trend->period_type],
        ]);
    }

    private function createCriticalIncident(DialysisSessionIndicator $indicator, string $reason): void
    {
        $exists = HemodialysisSessionIncident::query()
            ->where('hemodialysis_session_id', $indicator->session_id)
            ->where('metadata->source', 'dialysis_indicators')
            ->exists();

        if ($exists) {
            return;
        }

        $incident = HemodialysisSessionIncident::query()->create([
            'unit_id' => $indicator->unit_id,
            'patient_id' => $indicator->patient_id,
            'hemodialysis_session_id' => $indicator->session_id,
            'incident_type' => HemodialysisIncidentType::Other->value,
            'severity' => HemodialysisIncidentSeverity::Critical->value,
            'title' => 'dialysis_inadequacy',
            'description' => $reason,
            'occurred_at' => now(),
            'requires_medical_review' => true,
            'status' => HemodialysisIncidentStatus::Open->value,
            'metadata' => ['source' => 'dialysis_indicators', 'indicator_id' => $indicator->id],
        ]);

        $indicator->session()->update(['has_incident' => true, 'has_critical_event' => true, 'requires_medical_review' => true]);
        $this->audit->critical('dialysis_indicators.critical_event_created', $incident, ['indicator_id' => $indicator->id]);
    }

    private function notifyDoctor(DialysisSessionIndicator $indicator, string $title, string $severity): void
    {
        $session = $indicator->session;
        $doctor = $session?->prescribed_by ? $session->prescribedBy ?? null : null;

        $payload = [
            'title' => $title,
            'message' => ($indicator->patient?->display_name ?? 'Paciente').' - Kt/V '.($indicator->ktv_daugirdas ?? 'pendente').' / meta '.$indicator->ktv_target,
            'category' => 'dialysis',
            'severity' => $severity,
            'unit_id' => $indicator->unit_id,
            'metadata' => ['session_id' => $indicator->session_id, 'indicator_id' => $indicator->id, 'warnings' => $indicator->warnings],
        ];

        if ($doctor) {
            $this->notifications->notifyUser($doctor, $payload);
        } else {
            $this->notifications->notifyPermission('dialysis_indicators.calculate', $payload);
        }
    }
}
