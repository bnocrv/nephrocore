<?php

namespace App\Modules\Dialysis\Services;

use App\Models\User;
use App\Modules\Administration\Models\SystemSetting;
use App\Modules\Dialysis\Enums\DialysisRoomStatus;
use App\Modules\Dialysis\Enums\HemodialysisIncidentStatus;
use App\Modules\Dialysis\Enums\HemodialysisSessionShift;
use App\Modules\Dialysis\Models\DialysisRoom;
use App\Modules\Dialysis\Models\HemodialysisMonitoringAlert;
use App\Modules\Dialysis\Models\HemodialysisSessionIncident;
use Illuminate\Support\Carbon;

class DialysisRoomDashboardService
{
    public function __construct(
        private readonly DialysisRoomMapService $map,
        private readonly DialysisRoomKpiService $kpis,
    ) {}

    public function overview(array $filters, User $user): array
    {
        $filters = $this->normalizeFilters($filters, $user);
        $rooms = $this->rooms();
        $selectedRoom = $filters['room_id'] ? $rooms->firstWhere('id', (int) $filters['room_id']) : $rooms->first();

        return [
            'rooms' => $rooms->values()->all(),
            'selected_room' => $selectedRoom,
            'current_shift' => $filters['shift'],
            'filters' => $filters,
            'kpis' => $this->kpis->kpis($filters),
            'stations' => $this->map->stations($filters, $user)->all(),
            'alerts' => $this->alerts($filters),
            'critical_events' => $this->criticalEvents($filters),
            'last_updated_at' => now()->toIso8601String(),
            'refresh_seconds' => $this->setting('dialysis_room_dashboard_refresh_seconds', '30'),
            'views' => [
                'medical' => $user->hasPermission('dialysis_room_dashboard.medical_view'),
                'nursing' => $user->hasPermission('dialysis_room_dashboard.nursing_view'),
                'quick_actions' => $user->hasPermission('dialysis_room_dashboard.quick_actions'),
            ],
        ];
    }

    public function normalizeFilters(array $filters, User $user): array
    {
        return [
            'room_id' => filled($filters['room_id'] ?? null) ? (int) $filters['room_id'] : null,
            'shift' => $filters['shift'] ?? $this->setting('dialysis_room_dashboard_default_shift', $this->currentShift()),
            'date' => Carbon::parse($filters['date'] ?? today())->toDateString(),
            'status' => $filters['status'] ?? null,
            'critical_only' => filter_var($filters['critical_only'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'attention_only' => filter_var($filters['attention_only'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'isolation_only' => filter_var($filters['isolation_only'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'in_session_only' => filter_var($filters['in_session_only'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'free_only' => filter_var($filters['free_only'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'show_patient_name' => $this->canShowPatientName($user),
        ];
    }

    private function rooms()
    {
        return DialysisRoom::query()
            ->forCurrentUnit()
            ->whereIn('status', [DialysisRoomStatus::Operational->value, DialysisRoomStatus::Restricted->value])
            ->where('active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name', 'code', 'room_type', 'status', 'capacity'])
            ->map(fn (DialysisRoom $room): array => [
                'id' => $room->id,
                'name' => $room->name,
                'code' => $room->code,
                'type' => $room->display_type,
                'status' => $room->status,
                'status_label' => $room->display_status,
                'capacity' => $room->capacity,
            ]);
    }

    private function alerts(array $filters): array
    {
        return HemodialysisMonitoringAlert::query()
            ->with(['patient:id,full_name,registration_number', 'session:id,session_number,shift', 'station:id,code,room_id'])
            ->forCurrentUnit()
            ->open()
            ->when($filters['room_id'] ?? null, fn ($q, int $roomId) => $q->whereHas('station', fn ($station) => $station->where('room_id', $roomId)))
            ->latest('triggered_at')
            ->limit(20)
            ->get()
            ->map(fn ($alert): array => [
                'id' => $alert->id,
                'level' => $alert->alert_level,
                'level_label' => $alert->display_level,
                'type' => $alert->display_type,
                'title' => $alert->title,
                'message' => $alert->message,
                'patient' => $alert->patient?->display_name,
                'station' => $alert->station?->code,
                'duration_open' => $alert->duration_open,
                'triggered_at' => $alert->triggered_at?->toIso8601String(),
            ])->all();
    }

    private function criticalEvents(array $filters): array
    {
        return HemodialysisSessionIncident::query()
            ->with(['patient:id,full_name,registration_number', 'session:id,session_number,shift,room_id,station_id'])
            ->forCurrentUnit()
            ->whereIn('status', [HemodialysisIncidentStatus::Open->value, HemodialysisIncidentStatus::Monitoring->value, HemodialysisIncidentStatus::Referred->value])
            ->whereHas('session', fn ($q) => $q->when($filters['room_id'] ?? null, fn ($q, int $roomId) => $q->where('room_id', $roomId))->when($filters['shift'] ?? null, fn ($q, string $shift) => $q->where('shift', $shift)))
            ->latest('occurred_at')
            ->limit(20)
            ->get()
            ->map(fn ($incident): array => [
                'id' => $incident->id,
                'severity' => $incident->severity,
                'severity_label' => $incident->display_severity,
                'type' => $incident->display_type,
                'title' => $incident->title,
                'patient' => $incident->patient?->display_name,
                'session' => $incident->session?->session_number,
                'requires_medical_review' => (bool) $incident->requires_medical_review,
                'occurred_at' => $incident->occurred_at?->toIso8601String(),
            ])->all();
    }

    private function currentShift(): string
    {
        $hour = now()->hour;

        return match (true) {
            $hour < 12 => HemodialysisSessionShift::Morning->value,
            $hour < 18 => HemodialysisSessionShift::Afternoon->value,
            $hour < 23 => HemodialysisSessionShift::Evening->value,
            default => HemodialysisSessionShift::Night->value,
        };
    }

    private function canShowPatientName(User $user): bool
    {
        if (! filter_var($this->setting('dialysis_room_dashboard_show_patient_name', '1'), FILTER_VALIDATE_BOOLEAN)) {
            return false;
        }

        return ! $user->hasRole('auditor') && ! $user->hasRole('operator');
    }

    private function setting(string $key, string $fallback): string
    {
        return (string) (SystemSetting::query()->global()->byKey($key)->first()?->effectiveValue() ?? $fallback);
    }
}
