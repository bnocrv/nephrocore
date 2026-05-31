<?php

namespace App\Modules\Dialysis\Services;

use App\Models\User;
use App\Modules\Dialysis\Enums\HemodialysisIncidentStatus;
use App\Modules\Dialysis\Enums\HemodialysisSessionStatus;
use App\Modules\Dialysis\Models\DialysisRoom;
use App\Modules\Dialysis\Models\DialysisStation;
use App\Modules\Dialysis\Models\HemodialysisSession;
use App\Modules\NursingSAE\Models\NursingSAERecord;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class DialysisRoomMapService
{
    public function __construct(private readonly DialysisRoomStatusService $statusService) {}

    public function stations(array $filters, User $user): Collection
    {
        $date = Carbon::parse($filters['date'] ?? today())->toDateString();
        $showPatientName = (bool) ($filters['show_patient_name'] ?? true);

        $stations = DialysisStation::query()
            ->with([
                'room:id,unit_id,name,code,room_type,status,active,sort_order',
                'machine',
                'scheduleOccurrences' => fn ($query) => $query->with('patient:id,unit_id,full_name,registration_number,birth_date')->whereDate('occurrence_date', $date)->when($filters['shift'] ?? null, fn ($q, string $shift) => $q->whereHas('shift', fn ($shiftQuery) => $shiftQuery->where('code', $shift)))->whereIn('status', ['scheduled', 'confirmed', 'generated_session']),
                'hemodialysisSessions' => fn ($query) => $query
                    ->with([
                        'patient:id,unit_id,full_name,registration_number,birth_date',
                        'machine:id,code,name,manufacturer,model,status,active,available,blocked',
                        'sessionPrescription:id,hemodialysis_session_id,status,applied_at,has_overrides',
                        'indicator:id,session_id,ktv_daugirdas,overall_adequacy_status,data_completeness_percent,pre_bun_mg_dl,post_bun_mg_dl',
                        'latestLiveSnapshot',
                        'openMonitoringAlerts' => fn ($q) => $q->latest('triggered_at'),
                        'incidents' => fn ($q) => $q->whereIn('status', [HemodialysisIncidentStatus::Open->value, HemodialysisIncidentStatus::Monitoring->value, HemodialysisIncidentStatus::Referred->value])->latest('occurred_at'),
                    ])
                    ->whereDate('session_date', $date)
                    ->when($filters['shift'] ?? null, fn ($q, string $shift) => $q->where('shift', $shift))
                    ->whereIn('status', [
                        HemodialysisSessionStatus::Scheduled->value,
                        HemodialysisSessionStatus::Waiting->value,
                        HemodialysisSessionStatus::InProgress->value,
                        HemodialysisSessionStatus::Paused->value,
                        HemodialysisSessionStatus::Completed->value,
                        HemodialysisSessionStatus::Interrupted->value,
                    ]),
            ])
            ->forCurrentUnit()
            ->active()
            ->when($filters['room_id'] ?? null, fn ($query, int|string $roomId) => $query->where('room_id', $roomId))
            ->orderBy('row_label')
            ->orderBy('station_number')
            ->get();

        return $stations->map(fn (DialysisStation $station): array => $this->stationPayload($station, $user, $showPatientName))
            ->filter(fn (array $station): bool => $this->matchesVisualFilters($station, $filters))
            ->values();
    }

    public function station(DialysisStation $station, User $user, array $filters = []): array
    {
        $station->load([
            'room',
            'machine',
            'hemodialysisSessions.patient',
            'hemodialysisSessions.machine',
            'hemodialysisSessions.sessionPrescription',
            'hemodialysisSessions.indicator',
            'hemodialysisSessions.latestLiveSnapshot',
            'hemodialysisSessions.openMonitoringAlerts',
            'hemodialysisSessions.incidents',
        ]);

        return $this->stationPayload($station, $user, (bool) ($filters['show_patient_name'] ?? true));
    }

    private function stationPayload(DialysisStation $station, User $user, bool $showPatientName): array
    {
        $session = $this->preferredSession($station->hemodialysisSessions);
        $alerts = $session?->openMonitoringAlerts ?? collect();
        $criticalEvents = $session?->incidents ?? collect();
        $status = $this->statusService->compositeStatus($station, $station->machine, $session, $alerts, $criticalEvents);
        $snapshot = $session?->latestLiveSnapshot;
        $reservation = $station->scheduleOccurrences->first();
        $sae = $session ? NursingSAERecord::query()
            ->with(['latestEvolution', 'riskAssessments', 'prescriptions.latestCheck'])
            ->where('session_id', $session->id)
            ->latest('opened_at')
            ->first() : null;

        return [
            'station' => [
                'id' => $station->id,
                'code' => $station->code,
                'name' => $station->name,
                'number' => $station->station_number,
                'row' => $station->row_label,
                'type' => $station->display_type,
                'isolation_capable' => (bool) $station->isolation_capable,
                'emergency_capable' => (bool) $station->emergency_capable,
                'resources' => $station->resource_summary,
            ],
            'room' => $station->room ? ['id' => $station->room->id, 'name' => $station->room->name, 'code' => $station->room->code] : null,
            'machine' => $station->machine ? [
                'id' => $station->machine->id,
                'code' => $station->machine->code,
                'name' => $station->machine->display_name,
                'status' => $station->machine->status,
                'status_label' => $station->machine->display_status,
                'available' => (bool) $station->machine->available,
                'blocked' => (bool) $station->machine->blocked,
                'tdms_prepared' => (bool) $station->machine->supports_tdms,
            ] : null,
            'session' => $session ? $this->sessionPayload($session) : null,
            'patient' => $session?->patient ? [
                'id' => $session->patient->id,
                'display_name' => $showPatientName ? $session->patient->display_name : 'Paciente protegido',
                'registration_number' => $session->patient->registration_number,
                'age' => $session->patient->age,
            ] : ($reservation?->patient ? ['id' => $reservation->patient->id, 'display_name' => $showPatientName ? $reservation->patient->display_name : 'Paciente protegido', 'registration_number' => $reservation->patient->registration_number, 'age' => $reservation->patient->age] : null),
            'schedule_reservation' => $reservation ? ['id' => $reservation->id, 'status' => $reservation->status, 'confirmed' => $reservation->status === 'confirmed', 'session_generated' => (bool) $reservation->hemodialysis_session_id] : null,
            'latest_snapshot' => $snapshot ? [
                'id' => $snapshot->id,
                'status' => $snapshot->status,
                'status_label' => $snapshot->live_status_label,
                'snapshot_at' => $snapshot->snapshot_at?->toIso8601String(),
                'elapsed_minutes' => $snapshot->elapsed_minutes,
                'remaining_minutes' => $snapshot->remaining_minutes,
                'systolic_bp' => $snapshot->systolic_bp,
                'diastolic_bp' => $snapshot->diastolic_bp,
                'heart_rate' => $snapshot->heart_rate,
                'temperature' => $snapshot->temperature,
                'ultrafiltration_volume' => $snapshot->ultrafiltration_volume,
                'ultrafiltration_rate' => $snapshot->ultrafiltration_rate,
            ] : null,
            'active_alerts' => $alerts->map(fn ($alert): array => [
                'id' => $alert->id,
                'level' => $alert->alert_level,
                'level_label' => $alert->display_level,
                'type' => $alert->display_type,
                'title' => $alert->title,
                'message' => $alert->message,
                'duration_open' => $alert->duration_open,
                'triggered_at' => $alert->triggered_at?->toIso8601String(),
            ])->values()->all(),
            'critical_events' => $criticalEvents->map(fn ($incident): array => [
                'id' => $incident->id,
                'severity' => $incident->severity,
                'severity_label' => $incident->display_severity,
                'type' => $incident->display_type,
                'title' => $incident->title,
                'requires_medical_review' => (bool) $incident->requires_medical_review,
                'occurred_at' => $incident->occurred_at?->toIso8601String(),
            ])->values()->all(),
            'nursing_sae' => $sae ? [
                'id' => $sae->id,
                'status' => $sae->status,
                'status_label' => $sae->display_status,
                'open' => in_array($sae->status, ['open', 'pending'], true),
                'pending_checks' => $sae->prescriptions->filter(fn ($p) => ! $p->latestCheck)->count(),
                'high_or_critical_risks' => $sae->riskAssessments->whereIn('classification', ['high', 'critical'])->count(),
                'delayed_checks' => $sae->prescriptions->filter(fn ($p) => ! $p->latestCheck && $p->starts_at?->lt(now()->subMinutes(60)))->count(),
                'last_evolution' => $sae->latestEvolution?->recorded_at?->toIso8601String(),
            ] : null,
            'composite_status' => ['value' => $status->value, 'label' => $status->label(), 'tone' => $status->tone()],
            'actions_available' => $this->actionsAvailable($user, $session),
        ];
    }

    private function preferredSession(EloquentCollection|Collection $sessions): ?HemodialysisSession
    {
        $priority = [
            HemodialysisSessionStatus::InProgress->value => 10,
            HemodialysisSessionStatus::Paused->value => 9,
            HemodialysisSessionStatus::Waiting->value => 8,
            HemodialysisSessionStatus::Scheduled->value => 7,
            HemodialysisSessionStatus::Completed->value => 4,
            HemodialysisSessionStatus::Interrupted->value => 3,
        ];

        return $sessions->sortByDesc(fn (HemodialysisSession $session): int => $priority[$session->status] ?? 0)->first();
    }

    private function sessionPayload(HemodialysisSession $session): array
    {
        $startedAt = $session->started_at;
        $elapsed = $session->latestLiveSnapshot?->elapsed_minutes ?? ($startedAt ? (int) $startedAt->diffInMinutes(now()) : null);

        return [
            'id' => $session->id,
            'number' => $session->session_number,
            'date' => $session->session_date?->toDateString(),
            'shift' => $session->shift,
            'shift_label' => $session->display_shift,
            'status' => $session->status,
            'status_label' => $session->display_status,
            'started_at' => $session->started_at?->toIso8601String(),
            'scheduled_start_at' => $session->scheduled_start_at?->toIso8601String(),
            'elapsed_minutes' => $elapsed,
            'target_ultrafiltration' => $session->target_ultrafiltration,
            'achieved_ultrafiltration' => $session->latestLiveSnapshot?->ultrafiltration_volume ?? $session->achieved_ultrafiltration,
            'prescription_applied' => (bool) $session->sessionPrescription,
            'prescription_status' => $session->sessionPrescription?->display_status,
            'prescription_override' => (bool) $session->sessionPrescription?->has_overrides,
            'requires_medical_review' => (bool) $session->requires_medical_review,
            'indicator' => $session->indicator ? [
                'ktv_daugirdas' => $session->indicator->ktv_daugirdas,
                'overall_adequacy_status' => $session->indicator->overall_adequacy_status,
                'status_label' => $session->indicator->display_status,
                'lab_data_pending' => ! ($session->indicator->pre_bun_mg_dl && $session->indicator->post_bun_mg_dl),
                'data_completeness_percent' => $session->indicator->data_completeness_percent,
            ] : [
                'ktv_daugirdas' => null,
                'overall_adequacy_status' => 'not_calculated',
                'status_label' => 'Não calculado',
                'lab_data_pending' => true,
                'data_completeness_percent' => null,
            ],
        ];
    }

    private function actionsAvailable(User $user, ?HemodialysisSession $session): array
    {
        return [
            'view_session' => $session && $user->hasPermission('hemodialysis_sessions.view'),
            'quick_view' => $session && $user->hasPermission('dialysis_room_dashboard.live_data'),
            'open_record' => $session && ($user->hasPermission('clinical.view') || $user->hasPermission('patients.view')),
            'register_measurement' => $session && $user->hasPermission('hemodialysis_monitoring.create_measurement'),
            'register_incident' => $session && $user->hasPermission('hemodialysis_incidents.create'),
            'acknowledge_alert' => $user->hasPermission('hemodialysis_alerts.acknowledge') || $user->hasPermission('dialysis_room_dashboard.quick_actions'),
        ];
    }

    private function matchesVisualFilters(array $station, array $filters): bool
    {
        $status = $station['composite_status']['value'];

        if (($filters['status'] ?? null) && $filters['status'] !== $status) {
            return false;
        }

        if (($filters['critical_only'] ?? false) && $status !== 'critical') {
            return false;
        }

        if (($filters['attention_only'] ?? false) && $status !== 'attention') {
            return false;
        }

        if (($filters['isolation_only'] ?? false) && ! $station['station']['isolation_capable']) {
            return false;
        }

        if (($filters['in_session_only'] ?? false) && ! in_array($status, ['in_session', 'attention', 'critical'], true)) {
            return false;
        }

        if (($filters['free_only'] ?? false) && $status !== 'available') {
            return false;
        }

        return true;
    }
}
