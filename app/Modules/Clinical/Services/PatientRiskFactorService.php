<?php

namespace App\Modules\Clinical\Services;

use App\Models\User;
use App\Modules\Clinical\Enums\RiskSeverity;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Clinical\Models\PatientRiskFactor;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Core\Services\NotificationService;
use Illuminate\Http\Request;

class PatientRiskFactorService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
        private readonly NotificationService $notifications,
        private readonly PatientTimelineService $timeline,
    ) {}

    public function create(Patient $patient, array $data, User $actor, ?Request $request = null): PatientRiskFactor
    {
        $riskFactor = PatientRiskFactor::query()->create($data + ['unit_id' => $patient->unit_id, 'patient_id' => $patient->id, 'created_by' => $actor->id, 'updated_by' => $actor->id]);
        $this->audit('patient_risk_factors.created', $riskFactor, [], $this->safe($riskFactor), $request);
        $this->timelineEvent($riskFactor, 'Fator de risco identificado', $actor, $request);
        $this->notifyIfElevated($riskFactor);

        return $riskFactor->refresh();
    }

    public function update(PatientRiskFactor $riskFactor, array $data, User $actor, ?Request $request = null): PatientRiskFactor
    {
        $old = $riskFactor->only(array_keys($data));
        $riskFactor->fill($data + ['updated_by' => $actor->id])->save();
        $this->audit('patient_risk_factors.updated', $riskFactor, $old, $this->safe($riskFactor), $request);
        $this->timelineEvent($riskFactor, 'Fator de risco atualizado', $actor, $request);
        $this->notifyIfElevated($riskFactor);

        return $riskFactor->refresh();
    }

    public function deactivate(PatientRiskFactor $riskFactor, User $actor, ?Request $request = null): PatientRiskFactor
    {
        $riskFactor->forceFill(['active' => false, 'resolved_at' => now()->toDateString(), 'updated_by' => $actor->id])->save();
        $this->audit('patient_risk_factors.deactivated', $riskFactor, [], $this->safe($riskFactor), $request);
        $this->timelineEvent($riskFactor, 'Fator de risco inativado', $actor, $request);

        return $riskFactor->refresh();
    }

    private function timelineEvent(PatientRiskFactor $riskFactor, string $title, User $actor, ?Request $request): void
    {
        $this->timeline->automatic($riskFactor->patient, [
            'event_type' => 'observation',
            'category' => 'clinical',
            'title' => $title,
            'summary' => "{$riskFactor->display_name} · {$riskFactor->human_severity}",
            'severity' => $riskFactor->severity === RiskSeverity::Critical->value ? 'critical' : (in_array($riskFactor->severity, [RiskSeverity::High->value], true) ? 'warning' : 'info'),
            'visibility' => 'restricted',
            'is_important' => in_array($riskFactor->severity, [RiskSeverity::High->value, RiskSeverity::Critical->value], true),
            'metadata' => $this->meta($riskFactor),
        ], $actor, $riskFactor, $request);
    }

    private function notifyIfElevated(PatientRiskFactor $riskFactor): void
    {
        if (! in_array($riskFactor->severity, [RiskSeverity::High->value, RiskSeverity::Critical->value], true)) {
            return;
        }

        $this->notifications->notifyPermission('clinical_alerts.view', [
            'title' => 'Risco elevado identificado',
            'message' => "{$riskFactor->patient->display_name}: {$riskFactor->display_name}",
            'category' => 'clinical',
            'severity' => $riskFactor->severity === RiskSeverity::Critical->value ? 'critical' : 'warning',
            'unit_id' => $riskFactor->unit_id,
            'metadata' => $this->meta($riskFactor),
            'action_url' => route('clinical.patients.risk-factors.show', [$riskFactor->patient_id, $riskFactor]),
            'action_label' => 'Ver risco',
        ]);
    }

    private function audit(string $event, PatientRiskFactor $riskFactor, array $old, array $new, ?Request $request): void
    {
        $this->auditLogger->log(['event' => $event, 'auditable' => $riskFactor, 'old_values' => $old, 'new_values' => $new, 'metadata' => $this->meta($riskFactor), 'request' => $request]);
    }

    private function meta(PatientRiskFactor $riskFactor): array
    {
        return ['patient_id' => $riskFactor->patient_id, 'risk_factor_id' => $riskFactor->id, 'severity' => $riskFactor->severity, 'unit_id' => $riskFactor->unit_id, 'risk_factor_type' => $riskFactor->risk_factor_type];
    }

    private function safe(PatientRiskFactor $riskFactor): array
    {
        return $riskFactor->only(['risk_factor_type', 'title', 'severity', 'active']);
    }
}
