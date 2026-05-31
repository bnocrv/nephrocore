<?php

namespace App\Modules\Operations\Services;

use App\Models\User;
use App\Modules\Dialysis\Enums\DialysisMachineEventStatus;
use App\Modules\Dialysis\Enums\MonitoringAlertStatus;
use App\Modules\Dialysis\Models\DialysisMachineEvent;
use App\Modules\Dialysis\Models\HemodialysisMonitoringAlert;
use App\Modules\MedicalAppointments\Enums\MedicalAppointmentStatus;
use App\Modules\MedicalAppointments\Models\MedicalAppointment;
use App\Modules\NursingChecklists\Enums\NursingChecklistRunStatus;
use App\Modules\NursingChecklists\Models\NursingChecklistRun;
use App\Modules\Scheduling\Enums\SchedulingConflictStatus;
use App\Modules\Scheduling\Models\SchedulingConflict;
use Illuminate\Support\Collection;

class OperationalAlertAggregatorService
{
    use OperationalPanelQuerySupport;

    public function alerts(User $user, ?int $unitId = null, int $limit = 20): array
    {
        $unitId ??= $this->currentUnitId($user);

        return collect()
            ->merge($this->monitoringAlerts($unitId))
            ->merge($this->schedulingConflicts($unitId))
            ->merge($this->machineEvents($unitId))
            ->merge($this->checklists($unitId))
            ->merge($this->lateAppointments($unitId))
            ->sortByDesc(fn (array $alert): int => $this->weight($alert['severity']))
            ->take($limit)
            ->values()
            ->all();
    }

    private function monitoringAlerts(?int $unitId): Collection
    {
        if (! $this->tableReady('hemodialysis_monitoring_alerts')) {
            return collect();
        }

        return $this->forUnit(HemodialysisMonitoringAlert::query(), $unitId)
            ->with('patient')
            ->whereIn('status', [MonitoringAlertStatus::Open->value, MonitoringAlertStatus::Acknowledged->value])
            ->latest('triggered_at')
            ->limit(8)
            ->get()
            ->map(fn (HemodialysisMonitoringAlert $alert): array => [
                'source' => 'monitoring',
                'severity' => (string) $alert->alert_level,
                'title' => $alert->title,
                'description' => $alert->message ?: 'Alerta de monitoramento em sessão HD.',
                'patient' => $alert->patient?->full_name,
                'time' => $alert->triggered_at?->format('H:i') ?? $alert->created_at?->format('H:i'),
                'created_at' => $alert->triggered_at?->toIso8601String(),
            ]);
    }

    private function schedulingConflicts(?int $unitId): Collection
    {
        if (! $this->tableReady('scheduling_conflicts')) {
            return collect();
        }

        return $this->forUnit(SchedulingConflict::query(), $unitId)
            ->with('patient')
            ->where('status', SchedulingConflictStatus::Open->value)
            ->latest()
            ->limit(8)
            ->get()
            ->map(fn (SchedulingConflict $conflict): array => [
                'source' => 'scheduling',
                'severity' => $conflict->severity?->value ?? (string) $conflict->severity,
                'title' => $conflict->title,
                'description' => $conflict->description ?: 'Conflito aberto no motor de agendamentos.',
                'patient' => $conflict->patient?->full_name,
                'time' => $conflict->created_at?->format('H:i'),
                'created_at' => $conflict->created_at?->toIso8601String(),
            ]);
    }

    private function machineEvents(?int $unitId): Collection
    {
        if (! $this->tableReady('dialysis_machine_events')) {
            return collect();
        }

        return $this->forUnit(DialysisMachineEvent::query(), $unitId)
            ->whereIn('status', [DialysisMachineEventStatus::Open->value, DialysisMachineEventStatus::InProgress->value])
            ->latest('occurred_at')
            ->limit(8)
            ->get()
            ->map(fn (DialysisMachineEvent $event): array => [
                'source' => 'machine',
                'severity' => (string) $event->severity,
                'title' => $event->title,
                'description' => $event->description ?: 'Evento operacional de máquina aberto.',
                'patient' => null,
                'time' => $event->occurred_at?->format('H:i') ?? $event->created_at?->format('H:i'),
                'created_at' => $event->occurred_at?->toIso8601String(),
            ]);
    }

    private function checklists(?int $unitId): Collection
    {
        if (! $this->tableReady('nursing_checklist_runs')) {
            return collect();
        }

        return $this->forUnit(NursingChecklistRun::query(), $unitId)
            ->with('patient')
            ->whereIn('status', [NursingChecklistRunStatus::Pending->value, NursingChecklistRunStatus::InProgress->value, NursingChecklistRunStatus::Blocked->value])
            ->latest()
            ->limit(6)
            ->get()
            ->map(fn (NursingChecklistRun $run): array => [
                'source' => 'checklist',
                'severity' => $run->status === NursingChecklistRunStatus::Blocked->value ? 'critical' : 'warning',
                'title' => 'Checklist '.$run->display_status,
                'description' => 'Checklist assistencial ainda não concluído.',
                'patient' => $run->patient?->full_name,
                'time' => $run->created_at?->format('H:i'),
                'created_at' => $run->created_at?->toIso8601String(),
            ]);
    }

    private function lateAppointments(?int $unitId): Collection
    {
        if (! $this->tableReady('medical_appointments')) {
            return collect();
        }

        return $this->forUnit(MedicalAppointment::query(), $unitId)
            ->with('patient')
            ->whereDate('scheduled_at', today())
            ->where('scheduled_at', '<', now())
            ->whereIn('status', [MedicalAppointmentStatus::Scheduled->value, MedicalAppointmentStatus::Confirmed->value])
            ->oldest('scheduled_at')
            ->limit(6)
            ->get()
            ->map(fn (MedicalAppointment $appointment): array => [
                'source' => 'appointment',
                'severity' => 'warning',
                'title' => 'Consulta em atraso',
                'description' => 'Horário previsto '.$appointment->scheduled_at?->format('H:i').'.',
                'patient' => $appointment->patient?->full_name,
                'time' => $appointment->scheduled_at?->format('H:i'),
                'created_at' => $appointment->scheduled_at?->toIso8601String(),
            ]);
    }

    private function weight(string $severity): int
    {
        return match ($severity) {
            'critical', 'blocking' => 4,
            'warning' => 3,
            'attention' => 2,
            default => 1,
        };
    }
}
