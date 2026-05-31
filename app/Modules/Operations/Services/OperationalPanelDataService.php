<?php

namespace App\Modules\Operations\Services;

use App\Models\User;
use App\Modules\Administration\Models\ProfessionalRosterShift;
use App\Modules\Dialysis\Enums\HemodialysisSessionStatus;
use App\Modules\Dialysis\Models\HemodialysisSession;
use App\Modules\MedicalAppointments\Models\MedicalAppointment;

class OperationalPanelDataService
{
    use OperationalPanelQuerySupport;

    public function __construct(
        private readonly OperationalKpiService $kpis,
        private readonly OperationalAlertAggregatorService $alerts,
        private readonly OperationalUnitSnapshotService $snapshot,
        private readonly OperationalFlowService $flow,
        private readonly OperationalStatusService $status,
    ) {}

    public function data(User $user): array
    {
        $unitId = $this->currentUnitId($user);
        $summary = $this->kpis->summary($user, $unitId);
        $snapshot = $this->snapshot->snapshot($user, $unitId);
        $alerts = $this->alerts->alerts($user, $unitId);

        return [
            'unit' => ['id' => $unitId, 'name' => $this->unitName($unitId)],
            'status' => $this->status->status($summary, $snapshot, $alerts),
            'kpis' => $this->kpis->for($user, $unitId),
            'summary' => $summary,
            'unit_snapshot' => $snapshot,
            'flow' => $this->flow->flow($user, $unitId),
            'alerts' => $alerts,
            'critical_events' => collect($alerts)->whereIn('severity', ['critical', 'blocking'])->values()->all(),
            'hd_sessions' => $this->hdSessions($unitId),
            'appointments' => $this->appointments($unitId),
            'professionals_on_duty' => $this->professionalsOnDuty($unitId),
            'settings' => $this->settings(),
            'last_updated_at' => now()->toIso8601String(),
        ];
    }

    private function hdSessions(?int $unitId): array
    {
        if (! $this->tableReady('hemodialysis_sessions')) {
            return [];
        }

        return $this->forUnit(HemodialysisSession::query(), $unitId)
            ->with(['patient', 'station', 'machine'])
            ->whereDate('session_date', today())
            ->whereIn('status', [HemodialysisSessionStatus::Scheduled->value, HemodialysisSessionStatus::Waiting->value, HemodialysisSessionStatus::InProgress->value, HemodialysisSessionStatus::Paused->value])
            ->orderByRaw('scheduled_start_at is null, scheduled_start_at asc')
            ->limit(12)
            ->get()
            ->map(fn (HemodialysisSession $session): array => [
                'id' => $session->id,
                'patient' => $session->patient?->full_name ?? 'Paciente protegido',
                'status' => $session->display_status,
                'station' => $session->station?->code,
                'machine' => $session->machine?->code,
                'scheduled_at' => $session->scheduled_start_at?->format('H:i'),
                'started_at' => $session->started_at?->format('H:i'),
            ])
            ->all();
    }

    private function appointments(?int $unitId): array
    {
        if (! $this->tableReady('medical_appointments')) {
            return [];
        }

        return $this->forUnit(MedicalAppointment::query(), $unitId)
            ->with(['patient', 'professional'])
            ->whereDate('scheduled_at', today())
            ->orderBy('scheduled_at')
            ->limit(12)
            ->get()
            ->map(fn (MedicalAppointment $appointment): array => [
                'id' => $appointment->id,
                'patient' => $appointment->patient?->full_name ?? 'Paciente protegido',
                'professional' => $appointment->professional?->full_name,
                'status' => $appointment->display_status,
                'scheduled_at' => $appointment->scheduled_at?->format('H:i'),
                'late' => $appointment->is_late,
            ])
            ->all();
    }

    private function professionalsOnDuty(?int $unitId): array
    {
        if (! $this->tableReady('professional_roster_shifts')) {
            return [];
        }

        return $this->forUnit(ProfessionalRosterShift::query(), $unitId)
            ->with('professional')
            ->active()
            ->where('starts_at', '<=', now())
            ->where('ends_at', '>=', now())
            ->orderBy('starts_at')
            ->limit(12)
            ->get()
            ->map(fn (ProfessionalRosterShift $shift): array => [
                'id' => $shift->id,
                'name' => $shift->professional?->full_name ?? $shift->professional?->name ?? 'Profissional',
                'role' => $shift->role_name,
                'starts_at' => $shift->starts_at?->format('H:i'),
                'ends_at' => $shift->ends_at?->format('H:i'),
            ])
            ->all();
    }

    private function settings(): array
    {
        return [
            'refresh_seconds' => (int) $this->setting('operations_panel_refresh_seconds', 30),
            'show_sensitive_patient_data' => (bool) $this->setting('operations_panel_show_sensitive_patient_data', false),
            'high_contrast_mode' => (bool) $this->setting('operations_panel_high_contrast_mode', false),
            'tv_mode' => (bool) $this->setting('operations_panel_tv_mode', false),
            'alert_threshold_minutes' => (int) $this->setting('operations_panel_alert_threshold_minutes', 15),
            'sound_prepared' => (bool) $this->setting('operations_panel_enable_sound_prepared', false),
        ];
    }
}
