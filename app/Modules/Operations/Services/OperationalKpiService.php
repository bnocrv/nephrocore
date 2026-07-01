<?php

namespace App\Modules\Operations\Services;

use App\Models\User;
use App\Modules\Administration\Models\ProfessionalRosterShift;
use App\Modules\Dialysis\Enums\DialysisMachineEventSeverity;
use App\Modules\Dialysis\Enums\DialysisMachineEventStatus;
use App\Modules\Dialysis\Enums\HemodialysisSessionStatus;
use App\Modules\Dialysis\Enums\MonitoringAlertLevel;
use App\Modules\Dialysis\Enums\MonitoringAlertStatus;
use App\Modules\Dialysis\Models\DialysisMachine;
use App\Modules\Dialysis\Models\DialysisMachineEvent;
use App\Modules\Dialysis\Models\DialysisStation;
use App\Modules\Dialysis\Models\HemodialysisMonitoringAlert;
use App\Modules\Dialysis\Models\HemodialysisSession;
use App\Modules\MedicalAppointments\Enums\MedicalAppointmentStatus;
use App\Modules\MedicalAppointments\Models\MedicalAppointment;
use App\Modules\NursingChecklists\Enums\NursingChecklistRunStatus;
use App\Modules\NursingChecklists\Models\NursingChecklistRun;
use App\Modules\Scheduling\Enums\SchedulingConflictStatus;
use App\Modules\Scheduling\Enums\SchedulingSeverity;
use App\Modules\Scheduling\Models\SchedulingConflict;

class OperationalKpiService
{
    use OperationalPanelQuerySupport;

    public function for(User $user, ?int $unitId = null): array
    {
        $unitId ??= $this->currentUnitId($user);
        $patientsNow = $this->patientsNow($unitId);
        $hdInProgress = $this->hdInProgress($unitId);
        $lateAppointments = $this->lateAppointments($unitId);
        $criticalAlerts = $this->criticalAlerts($unitId);

        return [
            ['key' => 'patients_now', 'label' => 'Pacientes em atendimento', 'value' => $patientsNow, 'detail' => 'HD e consultas em curso', 'tone' => $patientsNow > 0 ? 'blue' : 'slate'],
            ['key' => 'hd_in_progress', 'label' => 'Sessões HD em andamento', 'value' => $hdInProgress, 'detail' => 'sessões abertas agora', 'tone' => $hdInProgress > 0 ? 'emerald' : 'slate'],
            ['key' => 'appointments_today', 'label' => 'Consultas hoje', 'value' => $this->appointmentsToday($unitId), 'detail' => $lateAppointments.' em atraso', 'tone' => $lateAppointments > 0 ? 'amber' : 'blue'],
            ['key' => 'occupancy', 'label' => 'Ocupação de posições', 'value' => $this->occupancyPercent($unitId).'%', 'detail' => 'cadeiras/boxes em uso', 'tone' => $this->occupancyPercent($unitId) >= 90 ? 'orange' : 'emerald'],
            ['key' => 'professionals_on_duty', 'label' => 'Profissionais de plantão', 'value' => $this->professionalsOnDuty($unitId), 'detail' => 'escala vigente', 'tone' => 'blue'],
            ['key' => 'active_alerts', 'label' => 'Alertas ativos', 'value' => $this->activeAlerts($unitId), 'detail' => $criticalAlerts.' críticos', 'tone' => $criticalAlerts > 0 ? 'red' : 'amber'],
            ['key' => 'pending_checklists', 'label' => 'Checklists pendentes', 'value' => $this->pendingChecklists($unitId), 'detail' => 'pré/pós e segurança', 'tone' => 'amber'],
            ['key' => 'scheduling_conflicts', 'label' => 'Conflitos de agenda', 'value' => $this->schedulingConflicts($unitId), 'detail' => 'abertos no motor', 'tone' => 'red'],
            ['key' => 'critical_events', 'label' => 'Eventos críticos', 'value' => $this->criticalEvents($unitId), 'detail' => 'máquinas/HD', 'tone' => 'red'],
            ['key' => 'tdms_ready', 'label' => 'TDMS preparado', 'value' => $this->tdmsReady($unitId), 'detail' => 'máquinas compatíveis', 'tone' => 'slate'],
        ];
    }

    public function summary(User $user, ?int $unitId = null): array
    {
        $unitId ??= $this->currentUnitId($user);

        return [
            'patients_now' => $this->patientsNow($unitId),
            'hd_in_progress' => $this->hdInProgress($unitId),
            'appointments_today' => $this->appointmentsToday($unitId),
            'late_appointments' => $this->lateAppointments($unitId),
            'professionals_on_duty' => $this->professionalsOnDuty($unitId),
            'active_alerts' => $this->activeAlerts($unitId),
            'critical_alerts' => $this->criticalAlerts($unitId),
            'pending_checklists' => $this->pendingChecklists($unitId),
            'scheduling_conflicts' => $this->schedulingConflicts($unitId),
            'critical_events' => $this->criticalEvents($unitId),
            'occupancy_percent' => $this->occupancyPercent($unitId),
        ];
    }

    private function patientsNow(?int $unitId): int
    {
        $patientIds = collect();
        if ($this->tableReady('hemodialysis_sessions')) {
            $patientIds = $patientIds->merge($this->forUnit(HemodialysisSession::query(), $unitId)->where('status', HemodialysisSessionStatus::InProgress->value)->pluck('patient_id'));
        }
        if ($this->tableReady('medical_appointments')) {
            $patientIds = $patientIds->merge($this->forUnit(MedicalAppointment::query(), $unitId)->whereIn('status', [MedicalAppointmentStatus::CheckedIn->value, MedicalAppointmentStatus::InProgress->value])->pluck('patient_id'));
        }

        return $patientIds->filter()->unique()->count();
    }

    private function hdInProgress(?int $unitId): int
    {
        return $this->tableReady('hemodialysis_sessions') ? $this->forUnit(HemodialysisSession::query(), $unitId)->where('status', HemodialysisSessionStatus::InProgress->value)->count() : 0;
    }

    private function appointmentsToday(?int $unitId): int
    {
        return $this->tableReady('medical_appointments') ? $this->forUnit(MedicalAppointment::query(), $unitId)->whereDate('scheduled_at', today())->count() : 0;
    }

    private function lateAppointments(?int $unitId): int
    {
        return $this->tableReady('medical_appointments') ? $this->forUnit(MedicalAppointment::query(), $unitId)->where('scheduled_at', '<', now())->whereIn('status', [MedicalAppointmentStatus::Scheduled->value, MedicalAppointmentStatus::Confirmed->value])->count() : 0;
    }

    private function professionalsOnDuty(?int $unitId): int
    {
        return $this->tableReady('professional_roster_shifts') ? $this->forUnit(ProfessionalRosterShift::query(), $unitId)->active()->where('starts_at', '<=', now())->where('ends_at', '>=', now())->distinct('professional_id')->count('professional_id') : 0;
    }

    private function activeAlerts(?int $unitId): int
    {
        return $this->tableReady('hemodialysis_monitoring_alerts') ? $this->forUnit(HemodialysisMonitoringAlert::query(), $unitId)->whereIn('status', [MonitoringAlertStatus::Open->value, MonitoringAlertStatus::Acknowledged->value])->count() : 0;
    }

    private function criticalAlerts(?int $unitId): int
    {
        $monitoring = $this->tableReady('hemodialysis_monitoring_alerts') ? $this->forUnit(HemodialysisMonitoringAlert::query(), $unitId)->whereIn('status', [MonitoringAlertStatus::Open->value, MonitoringAlertStatus::Acknowledged->value])->where('alert_level', MonitoringAlertLevel::Critical->value)->count() : 0;
        $conflicts = $this->tableReady('scheduling_conflicts') ? $this->forUnit(SchedulingConflict::query(), $unitId)->where('status', SchedulingConflictStatus::Open->value)->whereIn('severity', [SchedulingSeverity::Blocking->value, SchedulingSeverity::Critical->value])->count() : 0;

        return $monitoring + $conflicts + $this->criticalEvents($unitId);
    }

    private function pendingChecklists(?int $unitId): int
    {
        return $this->tableReady('nursing_checklist_runs') ? $this->forUnit(NursingChecklistRun::query(), $unitId)->whereIn('status', [NursingChecklistRunStatus::Pending->value, NursingChecklistRunStatus::InProgress->value, NursingChecklistRunStatus::Blocked->value])->count() : 0;
    }

    private function schedulingConflicts(?int $unitId): int
    {
        return $this->tableReady('scheduling_conflicts') ? $this->forUnit(SchedulingConflict::query(), $unitId)->where('status', SchedulingConflictStatus::Open->value)->count() : 0;
    }

    private function criticalEvents(?int $unitId): int
    {
        return $this->tableReady('dialysis_machine_events') ? $this->forUnit(DialysisMachineEvent::query(), $unitId)->whereIn('status', [DialysisMachineEventStatus::Open->value, DialysisMachineEventStatus::InProgress->value])->where('severity', DialysisMachineEventSeverity::Critical->value)->count() : 0;
    }

    private function occupancyPercent(?int $unitId): int
    {
        if (! $this->tableReady('dialysis_stations')) {
            return 0;
        }

        $total = $this->forUnit(DialysisStation::query(), $unitId)->where('active', true)->count();
        if ($total === 0) {
            return 0;
        }

        $occupied = $this->tableReady('hemodialysis_sessions') ? $this->forUnit(HemodialysisSession::query(), $unitId)->where('status', HemodialysisSessionStatus::InProgress->value)->whereNotNull('station_id')->distinct('station_id')->count('station_id') : 0;

        return (int) round(($occupied / $total) * 100);
    }

    private function tdmsReady(?int $unitId): int
    {
        return $this->tableReady('dialysis_machines') ? $this->forUnit(DialysisMachine::query(), $unitId)->where('active', true)->where('supports_tdms', true)->count() : 0;
    }
}
