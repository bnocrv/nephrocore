<?php

namespace App\Modules\Core\Services;

use App\Models\Security\Permission;
use App\Models\User;
use App\Modules\Administration\Models\HealthcareProfessional;
use App\Modules\Administration\Models\ProfessionalRosterShift;
use App\Modules\Administration\Models\ProfessionalShiftAttendanceRecord;
use App\Modules\Administration\Models\ProfessionalShiftSwapRequest;
use App\Modules\Administration\Models\ProfessionalUnitAssignment;
use App\Modules\Clinical\Services\ClinicalAlertService;
use App\Modules\Core\Services\Dashboard\ClinicalDashboardMetricProvider;
use App\Modules\Core\Services\Dashboard\RevenueCycleDashboardMetricProvider;
use App\Modules\Core\Services\Dashboard\SupplyChainDashboardMetricProvider;
use App\Modules\Dialysis\Enums\DialysisMachineEventSeverity;
use App\Modules\Dialysis\Enums\DialysisRoomStatus;
use App\Modules\Dialysis\Enums\DialysisStationStatus;
use App\Modules\Dialysis\Enums\HemodialysisSessionStatus;
use App\Modules\Dialysis\Models\DialysisMachine;
use App\Modules\Dialysis\Models\DialysisMachineEvent;
use App\Modules\Dialysis\Models\DialysisPrescription;
use App\Modules\Dialysis\Models\DialysisRoom;
use App\Modules\Dialysis\Models\DialysisStation;
use App\Modules\Dialysis\Models\HemodialysisMonitoringAlert;
use App\Modules\Dialysis\Models\HemodialysisScheduleBlock;
use App\Modules\Dialysis\Models\HemodialysisScheduleOccurrence;
use App\Modules\Dialysis\Models\HemodialysisSession;
use App\Modules\Dialysis\Models\HemodialysisSessionMeasurement;
use App\Modules\Dialysis\Models\HemodialysisSessionPrescription;
use App\Modules\NursingChecklists\Enums\NursingChecklistItemStatus;
use App\Modules\NursingChecklists\Enums\NursingChecklistRunStatus;
use App\Modules\NursingChecklists\Models\NursingChecklistRun;
use App\Modules\Scheduling\Enums\SchedulingConflictStatus;
use App\Modules\Scheduling\Enums\SchedulingSeverity;
use App\Modules\Scheduling\Enums\SchedulingSuggestionStatus;
use App\Modules\Scheduling\Models\SchedulingConflict;
use App\Modules\Scheduling\Models\SchedulingSuggestion;
use App\Services\Security\MasterProtectionService;
use App\Services\Security\SessionManagementService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

class DashboardOverviewService
{
    public function __construct(
        private readonly SessionManagementService $sessionManagementService,
        private readonly MasterProtectionService $masterProtectionService,
        private readonly NotificationService $notificationService,
        private readonly ClinicalAlertService $clinicalAlerts,
        private readonly ClinicalDashboardMetricProvider $clinicalMetrics,
        private readonly SupplyChainDashboardMetricProvider $supplyChainMetrics,
        private readonly RevenueCycleDashboardMetricProvider $revenueCycleMetrics,
    ) {}

    public function overviewFor(User $user): array
    {
        $allExecutiveMetrics = $this->getExecutiveMetrics($user);
        $executiveMetrics = $this->getFeaturedExecutiveMetrics($user, $allExecutiveMetrics);

        return [
            'profileSummary' => $this->getProfileSummary($user),
            'executiveMetrics' => $executiveMetrics,
            'complementaryMetrics' => $allExecutiveMetrics
                ->reject(fn (array $metric): bool => $executiveMetrics->contains('key', $metric['key']))
                ->values(),
            'operationalStatus' => $this->getOperationalStatus(),
            'clinicalSnapshot' => $this->getClinicalSnapshot($user),
            'securitySnapshot' => $this->getSecuritySnapshot(),
            'moduleCards' => $this->getModuleCardsForUser($user),
            'alerts' => $this->getAlertsForUser($user),
            'quickActions' => $this->getQuickActionsForUser($user),
        ];
    }

    public function getExecutiveMetrics(User $user): Collection
    {
        $metrics = [
            ['key' => 'operations_panel_status', 'title' => 'Painel operacional', 'value' => 'Ativo', 'variation' => 'tempo real', 'description' => 'Visão central de fluxo, ocupação e alertas da unidade.', 'icon' => 'monitor-dot', 'tone' => 'emerald', 'permission' => 'operations_realtime_panel.view'],
            ...$this->supplyChainMetrics->metrics(),
            ...$this->revenueCycleMetrics->metricsFor($user),
            ['key' => 'roster_shifts_today', 'title' => 'Plantões hoje', 'value' => (string) $this->rosterShiftsTodayCount(), 'variation' => 'hoje', 'description' => 'Plantões previstos para o dia.', 'icon' => 'calendar-days', 'tone' => 'blue', 'permission' => 'professional_rosters.view'],
            ['key' => 'scheduling_open_conflicts', 'title' => 'Conflitos de agenda', 'value' => (string) $this->schedulingOpenConflictsCount(), 'variation' => 'abertos', 'description' => 'Conflitos ativos detectados pelo motor de agendamentos.', 'icon' => 'calendar-x', 'tone' => 'amber', 'permission' => 'scheduling_conflicts.view'],
            ['key' => 'scheduling_critical_conflicts', 'title' => 'Conflitos críticos', 'value' => (string) $this->schedulingCriticalConflictsCount(), 'variation' => 'bloqueantes', 'description' => 'Conflitos críticos que protegem a operação clínica.', 'icon' => 'shield-alert', 'tone' => 'red', 'permission' => 'scheduling_conflicts.view'],
            ['key' => 'scheduling_pending_suggestions', 'title' => 'Sugestões pendentes', 'value' => (string) $this->schedulingPendingSuggestionsCount(), 'variation' => 'motor', 'description' => 'Alternativas aguardando decisão operacional.', 'icon' => 'sparkles', 'tone' => 'emerald', 'permission' => 'scheduling_suggestions.view'],
            ['key' => 'scheduling_recent_overrides', 'title' => 'Overrides agenda', 'value' => (string) $this->schedulingRecentOverridesCount(), 'variation' => '7 dias', 'description' => 'Sobrescritas recentes com justificativa auditada.', 'icon' => 'file-pen', 'tone' => 'amber', 'permission' => 'scheduling_conflicts.override'],
            ['key' => 'roster_on_duty', 'title' => 'Profissionais em plantão', 'value' => (string) $this->rosterOnDutyCount(), 'variation' => 'agora', 'description' => 'Profissionais com plantão vigente.', 'icon' => 'users-round', 'tone' => 'emerald', 'permission' => 'professional_rosters.view'],
            ['key' => 'roster_pending_swaps', 'title' => 'Trocas pendentes', 'value' => (string) $this->rosterPendingSwapsCount(), 'variation' => 'real', 'description' => 'Solicitações aguardando decisão.', 'icon' => 'repeat-2', 'tone' => 'amber', 'permission' => 'professional_shift_swaps.view'],
            ['key' => 'roster_recent_absences', 'title' => 'Faltas em plantão', 'value' => (string) $this->rosterRecentAbsencesCount(), 'variation' => '7 dias', 'description' => 'Ausências recentes em escalas.', 'icon' => 'calendar-x', 'tone' => 'red', 'permission' => 'professional_shift_attendance.view'],
            ['key' => 'roster_weekly_minutes', 'title' => 'Carga horária semanal', 'value' => (string) $this->rosterWeeklyWorkedMinutes().' min', 'variation' => 'semana', 'description' => 'Minutos realizados registrados.', 'icon' => 'clock', 'tone' => 'slate', 'permission' => 'professional_workload.view'],
            ['key' => 'professionals_active', 'title' => 'Profissionais ativos', 'value' => (string) $this->activeProfessionalCount(), 'variation' => 'real', 'description' => 'Profissionais aptos no contexto da unidade.', 'icon' => 'users-round', 'tone' => 'emerald', 'permission' => 'healthcare_professionals.view'],
            ['key' => 'physicians_active', 'title' => 'Médicos ativos', 'value' => (string) $this->activeProfessionalCount('physician'), 'variation' => 'real', 'description' => 'Médicos ativos com vínculo vigente.', 'icon' => 'stethoscope', 'tone' => 'blue', 'permission' => 'healthcare_professionals.view'],
            ['key' => 'nursing_active', 'title' => 'Enfermagem ativa', 'value' => (string) $this->activeNursingCount(), 'variation' => 'real', 'description' => 'Enfermeiros e técnicos ativos.', 'icon' => 'heart-pulse', 'tone' => 'blue', 'permission' => 'healthcare_professionals.view'],
            ['key' => 'professionals_restricted', 'title' => 'Profissionais restritos', 'value' => (string) $this->restrictedProfessionalCount(), 'variation' => 'real', 'description' => 'Profissionais suspensos ou inativos.', 'icon' => 'alert-triangle', 'tone' => 'amber', 'permission' => 'healthcare_professionals.view'],
            ['key' => 'assignments_expiring', 'title' => 'Vínculos vencendo', 'value' => (string) $this->expiringProfessionalAssignmentCount(), 'variation' => '30 dias', 'description' => 'Vínculos profissionais próximos do encerramento.', 'icon' => 'calendar-clock', 'tone' => 'amber', 'permission' => 'healthcare_professionals.view'],
            ...$this->clinicalMetrics->metrics(),
            ['key' => 'dialysis_stations_total', 'title' => 'Cadeiras HD', 'value' => (string) $this->dialysisStationCount(), 'variation' => 'real', 'description' => 'Posições ativas do centro de hemodiálise.', 'icon' => 'heart-pulse', 'tone' => 'blue', 'permission' => 'dialysis_facility.view'],
            ['key' => 'hd_schedule_today', 'title' => 'Sessões agendadas hoje', 'value' => (string) $this->hdScheduleTodayCount(), 'variation' => 'agenda HD', 'description' => 'Ocorrências operacionais previstas para hoje.', 'icon' => 'calendar-check', 'tone' => 'blue', 'permission' => 'hemodialysis_schedule.view'],
            ['key' => 'hd_schedule_urgent', 'title' => 'Encaixes urgentes', 'value' => (string) $this->hdScheduleUrgentCount(), 'variation' => 'hoje', 'description' => 'Encaixes urgentes previstos na operação.', 'icon' => 'alert-triangle', 'tone' => 'amber', 'permission' => 'hemodialysis_schedule.view'],
            ['key' => 'hd_schedule_blocks', 'title' => 'Bloqueios HD', 'value' => (string) $this->hdScheduleBlockCount(), 'variation' => 'ativos', 'description' => 'Bloqueios operacionais vigentes.', 'icon' => 'shield-alert', 'tone' => 'red', 'permission' => 'hemodialysis_schedule.view'],
            ['key' => 'dialysis_stations_available', 'title' => 'HD disponíveis', 'value' => (string) $this->dialysisAvailableStationCount(), 'variation' => 'real', 'description' => 'Posições disponíveis para operação.', 'icon' => 'check-circle', 'tone' => 'emerald', 'permission' => 'dialysis_facility.view'],
            ['key' => 'dialysis_stations_maintenance', 'title' => 'HD manutenção', 'value' => (string) $this->dialysisMaintenanceStationCount(), 'variation' => 'real', 'description' => 'Posições em manutenção operacional.', 'icon' => 'alert-triangle', 'tone' => 'amber', 'permission' => 'dialysis_facility.view'],
            ['key' => 'dialysis_operational_rooms', 'title' => 'Salas operacionais', 'value' => (string) $this->dialysisOperationalRoomCount(), 'variation' => 'real', 'description' => 'Salas HD ativas e operacionais.', 'icon' => 'building-2', 'tone' => 'slate', 'permission' => 'dialysis_facility.view'],
            ['key' => 'dialysis_isolation_capacity', 'title' => 'Isolamento HD', 'value' => (string) $this->dialysisIsolationAvailableCount(), 'variation' => 'real', 'description' => 'Posições de isolamento disponíveis.', 'icon' => 'shield-alert', 'tone' => 'red', 'permission' => 'dialysis_facility.view'],
            ['key' => 'dialysis_operational_rate', 'title' => 'Taxa operacional HD', 'value' => $this->dialysisOperationalRate().'%', 'variation' => 'capacidade', 'description' => 'Percentual de posições ativas disponíveis.', 'icon' => 'activity', 'tone' => 'emerald', 'permission' => 'dialysis_facility.view'],
            ['key' => 'dialysis_machines_total', 'title' => 'Máquinas HD', 'value' => (string) $this->dialysisMachineCount(), 'variation' => 'real', 'description' => 'Máquinas ativas cadastradas no centro HD.', 'icon' => 'cpu', 'tone' => 'blue', 'permission' => 'dialysis_machines.view'],
            ['key' => 'dialysis_machines_available', 'title' => 'Máquinas disponíveis', 'value' => (string) $this->dialysisMachineAvailableCount(), 'variation' => 'real', 'description' => 'Máquinas liberadas para operação.', 'icon' => 'check-circle', 'tone' => 'emerald', 'permission' => 'dialysis_machines.view'],
            ['key' => 'dialysis_machines_blocked', 'title' => 'Máquinas bloqueadas', 'value' => (string) $this->dialysisMachineBlockedCount(), 'variation' => 'real', 'description' => 'Máquinas bloqueadas por manutenção ou segurança.', 'icon' => 'lock', 'tone' => 'red', 'permission' => 'dialysis_machines.view'],
            ['key' => 'dialysis_machine_maintenance_due', 'title' => 'Manutenção vencida', 'value' => (string) $this->dialysisMachineMaintenanceDueCount(), 'variation' => 'real', 'description' => 'Máquinas com preventiva vencida.', 'icon' => 'wrench', 'tone' => 'amber', 'permission' => 'dialysis_machine_maintenance.view'],
            ['key' => 'dialysis_machine_calibration_due', 'title' => 'Calibração vencida', 'value' => (string) $this->dialysisMachineCalibrationDueCount(), 'variation' => 'real', 'description' => 'Máquinas com calibração vencida.', 'icon' => 'gauge', 'tone' => 'amber', 'permission' => 'dialysis_machine_maintenance.view'],
            ['key' => 'dialysis_machine_critical_events', 'title' => 'Eventos técnicos críticos', 'value' => (string) $this->dialysisMachineCriticalEventCount(), 'variation' => 'real', 'description' => 'Eventos críticos abertos em máquinas HD.', 'icon' => 'alert-triangle', 'tone' => 'red', 'permission' => 'dialysis_machine_events.view'],
            ['key' => 'dialysis_machine_tdms_ready', 'title' => 'Integração habilitada', 'value' => (string) $this->dialysisMachineTdmsCount(), 'variation' => 'máquinas', 'description' => 'Máquinas marcadas com suporte de integração.', 'icon' => 'network', 'tone' => 'slate', 'permission' => 'dialysis_machines.view'],
            ['key' => 'hd_sessions_today', 'title' => 'Sessões HD hoje', 'value' => (string) $this->hemodialysisSessionsTodayCount(), 'variation' => 'real', 'description' => 'Sessões HD programadas ou executadas hoje.', 'icon' => 'calendar-check', 'tone' => 'blue', 'permission' => 'hemodialysis_sessions.view'],
            ['key' => 'hd_patients_today', 'title' => 'Pacientes em diálise hoje', 'value' => (string) $this->hemodialysisPatientsTodayCount(), 'variation' => 'hoje', 'description' => 'Pacientes com sessão HD registrada para hoje.', 'icon' => 'users', 'tone' => 'blue', 'permission' => 'hemodialysis_sessions.view'],
            ['key' => 'hd_sessions_scheduled_today', 'title' => 'Sessões previstas', 'value' => (string) $this->hemodialysisScheduledTodayCount(), 'variation' => 'hoje', 'description' => 'Sessões HD agendadas ou aguardando início hoje.', 'icon' => 'calendar-days', 'tone' => 'blue', 'permission' => 'hemodialysis_sessions.view'],
            ['key' => 'hd_sessions_in_progress', 'title' => 'HD em andamento', 'value' => (string) $this->hemodialysisInProgressCount(), 'variation' => 'real', 'description' => 'Sessões HD atualmente em execução.', 'icon' => 'activity', 'tone' => 'emerald', 'permission' => 'hemodialysis_board.view'],
            ['key' => 'hd_sessions_completed_today', 'title' => 'Sessões finalizadas', 'value' => (string) $this->hemodialysisCompletedTodayCount(), 'variation' => 'hoje', 'description' => 'Sessões HD concluídas hoje.', 'icon' => 'check-circle', 'tone' => 'emerald', 'permission' => 'hemodialysis_sessions.view'],
            ['key' => 'hd_sessions_incidents', 'title' => 'HD com intercorrência', 'value' => (string) $this->hemodialysisIncidentCount(), 'variation' => 'real', 'description' => 'Sessões com intercorrência registrada.', 'icon' => 'alert-triangle', 'tone' => 'red', 'permission' => 'hemodialysis_sessions.view'],
            ['key' => 'hd_sessions_review', 'title' => 'HD aguardando revisão', 'value' => (string) $this->hemodialysisReviewCount(), 'variation' => 'real', 'description' => 'Sessões ou intercorrências exigindo revisão médica.', 'icon' => 'check-circle', 'tone' => 'amber', 'permission' => 'hemodialysis_incidents.review'],
            ['key' => 'hd_real_occupancy', 'title' => 'Ocupação HD real', 'value' => $this->hemodialysisRealOccupancy().'%', 'variation' => 'real', 'description' => 'Cadeiras ocupadas por sessões em andamento.', 'icon' => 'activity', 'tone' => 'emerald', 'permission' => 'hemodialysis_board.view'],
            ['key' => 'hd_machines_in_use', 'title' => 'Máquinas em uso', 'value' => (string) $this->hemodialysisMachinesInUseCount(), 'variation' => 'real', 'description' => 'Máquinas vinculadas a sessões em andamento.', 'icon' => 'cpu', 'tone' => 'blue', 'permission' => 'dialysis_machines.view'],
            ['key' => 'dialysis_current_prescriptions', 'title' => 'Prescrições atuais', 'value' => (string) $this->currentDialysisPrescriptionCount(), 'variation' => 'real', 'description' => 'Pacientes com prescrição dialítica atual ativa.', 'icon' => 'clipboard-list', 'tone' => 'emerald', 'permission' => 'dialysis_prescriptions.view'],
            ['key' => 'dialysis_expired_prescriptions', 'title' => 'Prescrições expiradas', 'value' => (string) $this->expiredDialysisPrescriptionCount(), 'variation' => 'real', 'description' => 'Prescrições dialíticas com validade expirada.', 'icon' => 'alert-triangle', 'tone' => 'red', 'permission' => 'dialysis_prescriptions.view'],
            ['key' => 'sessions_without_prescription', 'title' => 'Sessões sem prescrição', 'value' => (string) $this->sessionsWithoutPrescriptionCount(), 'variation' => 'real', 'description' => 'Sessões HD sem snapshot de prescrição aplicado.', 'icon' => 'clipboard-x', 'tone' => 'amber', 'permission' => 'session_prescriptions.apply'],
            ['key' => 'session_prescription_overrides', 'title' => 'Overrides recentes', 'value' => (string) $this->recentPrescriptionOverrideCount(), 'variation' => '7 dias', 'description' => 'Aplicações com ajuste justificado.', 'icon' => 'file-pen', 'tone' => 'amber', 'permission' => 'dialysis_prescriptions.view'],
            ['key' => 'dialysis_prescription_review', 'title' => 'Prescrições em revisão', 'value' => (string) $this->dialysisPrescriptionReviewCount(), 'variation' => 'real', 'description' => 'Prescrições sinalizadas para revisão médica.', 'icon' => 'shield-alert', 'tone' => 'red', 'permission' => 'dialysis_prescriptions.finalize'],
            ['key' => 'hd_monitoring_sessions', 'title' => 'Sessões monitoradas', 'value' => (string) $this->monitoringSessionsCount(), 'variation' => 'real', 'description' => 'Sessões em andamento com monitoramento.', 'icon' => 'activity', 'tone' => 'blue', 'permission' => 'hemodialysis_monitoring.view'],
            ['key' => 'hd_monitoring_open_alerts', 'title' => 'Alertas HD abertos', 'value' => (string) $this->monitoringOpenAlertsCount(), 'variation' => 'real', 'description' => 'Alertas ativos no monitoramento HD.', 'icon' => 'bell', 'tone' => 'amber', 'permission' => 'hemodialysis_alerts.view'],
            ['key' => 'hd_monitoring_critical_alerts', 'title' => 'Alertas HD críticos', 'value' => (string) $this->monitoringCriticalAlertsCount(), 'variation' => 'real', 'description' => 'Alertas críticos ainda abertos.', 'icon' => 'alert-triangle', 'tone' => 'red', 'permission' => 'hemodialysis_alerts.view'],
            ['key' => 'hd_prescription_deviations', 'title' => 'Desvios prescrição HD', 'value' => (string) $this->monitoringPrescriptionDeviationCount(), 'variation' => '24h', 'description' => 'Medições recentes com desvio de prescrição.', 'icon' => 'file-pen', 'tone' => 'amber', 'permission' => 'hemodialysis_monitoring.view'],
            ['key' => 'hd_machines_alarm', 'title' => 'Máquinas em alarme', 'value' => (string) $this->monitoringMachinesAlarmCount(), 'variation' => 'real', 'description' => 'Máquinas com alerta operacional aberto.', 'icon' => 'cpu', 'tone' => 'red', 'permission' => 'hemodialysis_alerts.view'],
            ['key' => 'nursing_checklists_pending', 'title' => 'Checklists pendentes', 'value' => (string) $this->nursingChecklistPendingCount(), 'variation' => 'real', 'description' => 'Execuções de enfermagem ainda abertas.', 'icon' => 'clipboard-list', 'tone' => 'amber', 'permission' => 'nursing_checklists.view'],
            ['key' => 'nursing_checklists_blocked', 'title' => 'Checklists bloqueados', 'value' => (string) $this->nursingChecklistBlockedCount(), 'variation' => 'real', 'description' => 'Checklists com obrigatório pendente ou falha bloqueante.', 'icon' => 'shield-alert', 'tone' => 'red', 'permission' => 'nursing_checklists.view'],
            ['key' => 'nursing_checklist_critical_failures', 'title' => 'Falhas críticas checklist', 'value' => (string) $this->nursingChecklistCriticalFailureCount(), 'variation' => 'real', 'description' => 'Itens críticos de checklist com falha registrada.', 'icon' => 'alert-triangle', 'tone' => 'red', 'permission' => 'nursing_checklists.view'],
            ['key' => 'sessions_waiting_checklist', 'title' => 'HD aguardando checklist', 'value' => (string) $this->sessionsWaitingChecklistCount(), 'variation' => 'real', 'description' => 'Sessões planejadas sem checklist pré-HD concluído.', 'icon' => 'clipboard-check', 'tone' => 'amber', 'permission' => 'nursing_checklists.view'],
            ['key' => 'nursing_checklists_shift_done', 'title' => 'Checklists no turno', 'value' => (string) $this->nursingChecklistCompletedInShiftCount(), 'variation' => 'turno', 'description' => 'Checklists concluídos no turno atual.', 'icon' => 'check-circle', 'tone' => 'emerald', 'permission' => 'nursing_checklists.view'],
            ['key' => 'active_users', 'title' => 'Usuários ativos', 'value' => (string) User::query()->active()->count(), 'variation' => 'real', 'description' => 'Contas habilitadas no painel.', 'icon' => 'users', 'tone' => 'slate', 'permission' => 'users.view'],
            ['key' => 'admin_sessions', 'title' => 'Sessões administrativas', 'value' => (string) $this->sessionManagementService->countActiveSessions(), 'variation' => 'real', 'description' => 'Sessões registradas em database.', 'icon' => 'activity', 'tone' => 'blue', 'permission' => 'sessions.view'],
            ['key' => 'enabled_modules', 'title' => 'Módulos habilitados', 'value' => (string) $this->getModuleCardsForUser($user)->count(), 'variation' => 'RBAC', 'description' => 'Áreas visíveis conforme permissões.', 'icon' => 'layout-grid', 'tone' => 'primary', 'permission' => 'dashboard.view'],
            ['key' => 'security', 'title' => 'Status de segurança', 'value' => $this->databaseIsConnected() ? 'OK' : 'Atenção', 'variation' => 'governança', 'description' => 'RBAC, sessão e banco sob monitoramento.', 'icon' => 'shield-check', 'tone' => 'emerald', 'permission' => 'security.view'],
            ['key' => 'notifications', 'title' => 'Notificações não lidas', 'value' => (string) $this->notificationService->unreadCount($user), 'variation' => 'real', 'description' => 'Comunicações internas pendentes no painel.', 'icon' => 'bell', 'tone' => 'blue', 'permission' => 'notifications.view'],
        ];

        return $this->visibleMetricsFor($user, $metrics);
    }

    private function visibleMetricsFor(User $user, array $metrics): Collection
    {
        return collect($metrics)
            ->filter(fn (array $metric): bool => $user->hasPermission($metric['permission']))
            ->values();
    }

    private function getFeaturedExecutiveMetrics(User $user, ?Collection $metrics = null): Collection
    {
        $priorities = $this->featuredMetricPrioritiesFor($user);

        return ($metrics ?? $this->getExecutiveMetrics($user))
            ->sortBy(fn (array $metric): int => ($index = array_search($metric['key'], $priorities, true)) === false ? 999 : $index)
            ->take(8)
            ->values();
    }

    private function featuredMetricPrioritiesFor(User $user): array
    {
        return match (true) {
            $user->hasRole('billing') => ['monthly_billing', 'financial_operational_balance', 'financial_monthly_revenue', 'financial_overdue', 'sus_open_glosses', 'insurance_billing_open_batches'],
            $user->hasRole('inventory_manager') => ['inventory_low_stock', 'inventory_expiring_batches', 'inventory_open_recalls', 'inventory_quarantined_batches', 'purchase_pending_orders'],
            $user->hasRole('doctor') => ['patients', 'critical_patients', 'exam_critical', 'medical_appointments_today', 'hd_sessions_today'],
            $user->hasRole('nurse') => ['operations_panel_status', 'hd_sessions_in_progress', 'hd_monitoring_open_alerts', 'nursing_checklists_pending', 'scheduling_open_conflicts'],
            $user->hasRole('auditor') => ['operations_panel_status', 'critical_timeline_events', 'inventory_open_recalls', 'scheduling_critical_conflicts'],
            default => ['operations_panel_status', 'patients', 'hd_sessions_in_progress', 'scheduling_open_conflicts', 'inventory_low_stock', 'monthly_billing'],
        };
    }

    public function getOperationalStatus(): Collection
    {
        return collect([
            ['label' => 'Banco de dados', 'value' => $this->databaseIsConnected() ? 'Conectado' : 'Indisponível', 'icon' => 'database', 'status' => $this->databaseIsConnected() ? 'success' : 'danger', 'detail' => 'Conexão MySQL principal.'],
            ['label' => 'Health check', 'value' => route('health', absolute: false), 'icon' => 'check-circle', 'status' => 'success', 'detail' => 'Endpoint técnico ativo.'],
            ['label' => 'Sessões ativas', 'value' => (string) $this->sessionManagementService->countActiveSessions(), 'icon' => 'activity', 'status' => 'info', 'detail' => 'Leitura real da tabela sessions.'],
            ['label' => 'Ambiente', 'value' => strtoupper(app()->environment()), 'icon' => 'shield-check', 'status' => 'neutral', 'detail' => config('nephrocore.system.environment_label')],
            ['label' => 'Fila', 'value' => config('queue.default'), 'icon' => 'layers', 'status' => 'info', 'detail' => 'Driver operacional configurado.'],
            ['label' => 'Comunicação', 'value' => $this->notificationService->smtpConfigured() ? 'SMTP pronto' : 'Email em log', 'icon' => 'mail', 'status' => $this->notificationService->smtpConfigured() ? 'success' : 'warning', 'detail' => 'Configuração global de email para notificações.'],
            ['label' => 'Cache', 'value' => config('cache.default'), 'icon' => 'database', 'status' => 'info', 'detail' => 'Store de cache configurado.'],
            ['label' => 'Servidor', 'value' => now()->format('H:i:s'), 'icon' => 'clock', 'status' => 'neutral', 'detail' => 'Horário atual do servidor.'],
            ['label' => 'Timezone', 'value' => config('app.timezone'), 'icon' => 'globe-2', 'status' => 'neutral', 'detail' => 'Base temporal do sistema.'],
        ]);
    }

    public function getClinicalSnapshot(User $user): Collection
    {
        return $this->clinicalMetrics->snapshotFor($user);
    }

    public function getSecuritySnapshot(): array
    {
        return [
            'activeUsers' => User::query()->active()->count(),
            'inactiveUsers' => User::query()->where(fn ($query) => $query->where('active', false)->orWhere('is_active', false))->count(),
            'activeMasters' => $this->masterProtectionService->activeMasterCount(),
            'activeSessions' => $this->sessionManagementService->countActiveSessions(),
            'criticalPermissions' => Permission::query()->whereIn('name', config('nephrocore.security.protected_permissions'))->count(),
        ];
    }

    public function getModuleCardsForUser(User $user): Collection
    {
        return collect([
            ['title' => 'Administração', 'description' => 'Usuários, segurança, sessões e governança.', 'icon' => 'building-2', 'permission' => 'users.view', 'required' => 'users.view', 'progress' => 82, 'status' => 'Ativo', 'href' => route('administration.users.index')],
            ['title' => 'Clínico', 'description' => 'Pacientes, prontuário, exames e evolução assistencial.', 'icon' => 'stethoscope', 'permission' => 'clinical.view', 'required' => 'clinical.view', 'progress' => 88, 'status' => 'Ativo', 'href' => route('clinical.patients.index')],
            ['title' => 'Hemodiálise', 'description' => 'Sessões HD, máquinas, cadeiras e prescrição dialítica.', 'icon' => 'heart-pulse', 'permission' => 'dialysis.view', 'required' => 'dialysis.view', 'progress' => 64, 'status' => 'Ativo', 'href' => route('dialysis.room-dashboard.index')],
            ['title' => 'Operação em tempo real', 'description' => 'Fluxo assistencial, ocupação, escalas e alertas em uma tela central.', 'icon' => 'monitor-dot', 'permission' => 'operations_realtime_panel.view', 'required' => 'operations_realtime_panel.view', 'progress' => 78, 'status' => 'Ativo', 'href' => route('operations.realtime-panel.index')],
            ['title' => 'Faturamento', 'description' => 'SUS, convênios, TISS, glosas e ciclo financeiro.', 'icon' => 'receipt', 'permission' => 'billing.view', 'required' => 'billing.view', 'progress' => 84, 'status' => 'Ativo', 'href' => route('billing.insurance-providers.index')],
            ['title' => 'Estoque', 'description' => 'Farmácia, estoque, lotes, validade e consumo.', 'icon' => 'package', 'permission' => 'inventory.view', 'required' => 'inventory.view', 'progress' => 74, 'status' => 'Ativo', 'href' => route('inventory.dashboard')],
            ['title' => 'Compliance', 'description' => 'LGPD, evidências regulatórias e governança.', 'icon' => 'shield-check', 'permission' => 'compliance.dashboard.view', 'required' => 'compliance.dashboard.view', 'progress' => 76, 'status' => 'Governança', 'href' => route('compliance.index')],
            ['title' => 'Indicadores', 'description' => 'Indicadores executivos, clínicos e operacionais.', 'icon' => 'bar-chart-3', 'permission' => 'analytics.view', 'required' => 'analytics.view', 'progress' => 68, 'status' => 'Ativo', 'href' => route('analytics.index')],
        ])->filter(fn (array $module): bool => $user->hasPermission($module['permission']))->values();
    }

    public function getAlertsForUser(User $user): Collection
    {
        $alerts = collect([
            ['category' => 'segurança', 'severity' => 'success', 'title' => 'Permissões carregadas', 'description' => 'Papéis e permissões foram sincronizados.', 'time' => now()->subMinutes(7)->format('H:i'), 'action' => 'Revisar matriz quando necessário', 'icon' => 'shield-check', 'permission' => 'security.view'],
            ['category' => 'operação', 'severity' => 'info', 'title' => 'Rotina operacional ativa', 'description' => 'Use a Central para acompanhar filas, sessões e pendências da unidade.', 'time' => now()->subMinutes(14)->format('H:i'), 'action' => 'Abrir filas de trabalho', 'icon' => 'activity', 'permission' => 'dashboard.view'],
            ['category' => 'clínico', 'severity' => 'warning', 'title' => 'Pacientes exigem acompanhamento', 'description' => $this->clinicalAlerts->criticalPatientCount().' paciente(s) com sinalização crítica ou alerta clínico.', 'time' => now()->subMinutes(31)->format('H:i'), 'action' => 'Abrir prontuário e revisar alertas', 'icon' => 'stethoscope', 'permission' => 'clinical.view'],
            ['category' => 'estoque', 'severity' => 'warning', 'title' => 'Estoque precisa de revisão', 'description' => $this->supplyChainMetrics->inventoryLowStockCount().' item(ns) abaixo do mínimo e '.$this->supplyChainMetrics->inventoryExpiringBatchCount().' lote(s) próximos do vencimento.', 'time' => now()->subMinutes(44)->format('H:i'), 'action' => 'Abrir alertas de estoque', 'icon' => 'package-x', 'permission' => 'inventory.view'],
            ['category' => 'faturamento', 'severity' => 'info', 'title' => 'Receita em acompanhamento', 'description' => 'Revise glosas, lotes e pendências antes do fechamento.', 'time' => now()->subHour()->format('H:i'), 'action' => 'Abrir faturamento', 'icon' => 'receipt', 'permission' => 'billing.view'],
            ['category' => 'sistema', 'severity' => 'success', 'title' => 'Banco conectado', 'description' => 'A conexão principal respondeu no painel operacional.', 'time' => now()->format('H:i'), 'action' => 'Monitorar health check', 'icon' => 'database', 'permission' => 'dashboard.view'],
        ])->merge($this->notificationService->operationalAlerts($user)->map(fn (array $alert): array => [
            'category' => $alert['category'],
            'severity' => $alert['severity'],
            'title' => $alert['title'],
            'description' => $alert['description'],
            'time' => now()->format('H:i'),
            'action' => 'Ver central de notificações',
            'icon' => $alert['icon'],
            'permission' => $alert['permission'],
        ]));

        return $alerts->filter(fn (array $alert): bool => $user->hasPermission($alert['permission']))->values();
    }

    public function getQuickActionsForUser(User $user): Collection
    {
        return collect([
            ['label' => 'Gerenciar usuários', 'description' => 'Perfis, status e proteção master.', 'icon' => 'users', 'href' => route('administration.users.index'), 'permission' => 'users.view', 'available' => true],
            ['label' => 'Ver segurança', 'description' => 'Painel administrativo e recomendações.', 'icon' => 'shield-check', 'href' => route('administration.security.index'), 'permission' => 'security.view', 'available' => true],
            ['label' => 'Ver sessões', 'description' => 'Sessões ativas e encerramento controlado.', 'icon' => 'activity', 'href' => route('administration.sessions.index'), 'permission' => 'sessions.view', 'available' => true],
            ['label' => 'Matriz RBAC', 'description' => 'Roles e permissões granulares.', 'icon' => 'key-round', 'href' => route('administration.permissions.index'), 'permission' => 'permissions.manage', 'available' => true],
            ['label' => 'Novo paciente', 'description' => 'Cadastro administrativo e clínico inicial.', 'icon' => 'user-plus', 'href' => route('clinical.patients.create'), 'permission' => 'patients.create', 'available' => true],
            ['label' => 'Nova sessão HD', 'description' => 'Criar sessão operacional com sala, estação e máquina.', 'icon' => 'heart-pulse', 'href' => Route::has('dialysis.sessions.create') ? route('dialysis.sessions.create') : '#', 'permission' => 'hemodialysis_sessions.create', 'available' => Route::has('dialysis.sessions.create')],
            ['label' => 'Dashboard Sala HD', 'description' => 'Ocupação em tempo real, alertas ativos e eventos críticos abertos.', 'icon' => 'activity', 'href' => route('dialysis.room-dashboard.index'), 'permission' => 'dialysis_room_dashboard.view', 'available' => true],
            ['label' => 'Painel operacional', 'description' => 'Visão central em tempo real da unidade.', 'icon' => 'monitor-dot', 'href' => route('operations.realtime-panel.index'), 'permission' => 'operations_realtime_panel.view', 'available' => true],
            ['label' => 'Adequação dialítica', 'description' => 'Relatório de Kt/V, URR e qualidade terapêutica.', 'icon' => 'bar-chart-3', 'href' => route('dialysis.adequacy-report.index'), 'permission' => 'dialysis_indicators.view_adequacy_report', 'available' => true],
            ['label' => 'Entrada de estoque', 'description' => 'Movimentar lotes, consumo e validade.', 'icon' => 'package', 'href' => route('inventory.movements.index'), 'permission' => 'inventory_movements.entry', 'available' => true],
        ])->filter(fn (array $action): bool => $user->hasPermission($action['permission']))->values();
    }

    private function getProfileSummary(User $user): array
    {
        $role = $user->roles->first()?->display_name ?? str($user->role)->headline()->toString();

        return [
            'name' => $user->full_name,
            'role' => $role,
            'headline' => match (true) {
                $user->hasRole('master') => 'Visão total de segurança, governança e módulos.',
                $user->hasRole('administrator') => 'Visão administrativa e operacional da clínica.',
                $user->hasRole('doctor') => 'Foco clínico, pacientes e alertas assistenciais.',
                $user->hasRole('nurse') => 'Foco operacional em hemodiálise e sala HD.',
                $user->hasRole('billing') => 'Foco financeiro, guias, convênios e glosas.',
                $user->hasRole('inventory_manager') => 'Foco em estoque, validade, lote e consumo.',
                $user->hasRole('auditor') => 'Foco em compliance, segurança e permissões.',
                default => 'Visão operacional conforme permissões liberadas.',
            },
            'lastLogin' => $user->last_login_at?->format('d/m/Y H:i') ?? 'Primeiro acesso',
            'environment' => strtoupper(app()->environment()),
            'generatedAt' => now()->translatedFormat('d \\d\\e F \\d\\e Y, H:i'),
        ];
    }

    private function databaseIsConnected(): bool
    {
        try {
            DB::select('select 1');

            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    private function dialysisReady(): bool
    {
        try {
            return Schema::hasTable('dialysis_stations') && Schema::hasTable('dialysis_rooms');
        } catch (\Throwable) {
            return false;
        }
    }

    private function dialysisMachinesReady(): bool
    {
        try {
            return Schema::hasTable('dialysis_machines') && Schema::hasTable('dialysis_machine_events');
        } catch (\Throwable) {
            return false;
        }
    }

    private function dialysisStationCount(): int
    {
        return $this->dialysisReady() ? DialysisStation::query()->forCurrentUnit()->active()->count() : 0;
    }

    private function dialysisAvailableStationCount(): int
    {
        return $this->dialysisReady() ? DialysisStation::query()->forCurrentUnit()->available()->count() : 0;
    }

    private function dialysisMaintenanceStationCount(): int
    {
        return $this->dialysisReady() ? DialysisStation::query()->forCurrentUnit()->where('status', DialysisStationStatus::Maintenance->value)->count() : 0;
    }

    private function dialysisOperationalRoomCount(): int
    {
        return $this->dialysisReady() ? DialysisRoom::query()->forCurrentUnit()->where('status', DialysisRoomStatus::Operational->value)->where('active', true)->count() : 0;
    }

    private function dialysisIsolationAvailableCount(): int
    {
        return $this->dialysisReady() ? DialysisStation::query()->forCurrentUnit()->available()->where('isolation_capable', true)->count() : 0;
    }

    private function dialysisMachineCount(): int
    {
        return $this->dialysisMachinesReady() ? DialysisMachine::query()->forCurrentUnit()->active()->count() : 0;
    }

    private function dialysisMachineAvailableCount(): int
    {
        return $this->dialysisMachinesReady() ? DialysisMachine::query()->forCurrentUnit()->available()->count() : 0;
    }

    private function dialysisMachineBlockedCount(): int
    {
        return $this->dialysisMachinesReady() ? DialysisMachine::query()->forCurrentUnit()->blocked()->count() : 0;
    }

    private function dialysisMachineMaintenanceDueCount(): int
    {
        return $this->dialysisMachinesReady() ? DialysisMachine::query()->forCurrentUnit()->dueForMaintenance()->count() : 0;
    }

    private function dialysisMachineCalibrationDueCount(): int
    {
        return $this->dialysisMachinesReady() ? DialysisMachine::query()->forCurrentUnit()->dueForCalibration()->count() : 0;
    }

    private function dialysisMachineTdmsCount(): int
    {
        return $this->dialysisMachinesReady() ? DialysisMachine::query()->forCurrentUnit()->supportsTdms()->count() : 0;
    }

    private function dialysisMachineCriticalEventCount(): int
    {
        return $this->dialysisMachinesReady() ? DialysisMachineEvent::query()->forCurrentUnit()->where('severity', DialysisMachineEventSeverity::Critical->value)->whereIn('status', ['open', 'in_progress'])->count() : 0;
    }

    private function dialysisOperationalRate(): float
    {
        $total = $this->dialysisStationCount();

        return $total > 0 ? round(($this->dialysisAvailableStationCount() / $total) * 100, 1) : 0;
    }

    private function hemodialysisSessionsReady(): bool
    {
        try {
            return Schema::hasTable('hemodialysis_sessions');
        } catch (\Throwable) {
            return false;
        }
    }

    private function dialysisPrescriptionsReady(): bool
    {
        try {
            return Schema::hasTable('dialysis_prescriptions') && Schema::hasTable('hemodialysis_session_prescriptions');
        } catch (\Throwable) {
            return false;
        }
    }

    private function hemodialysisSessionsTodayCount(): int
    {
        return $this->hemodialysisSessionsReady() ? HemodialysisSession::query()->forCurrentUnit()->whereDate('session_date', today())->count() : 0;
    }

    private function hemodialysisPatientsTodayCount(): int
    {
        return $this->hemodialysisSessionsReady() ? HemodialysisSession::query()->forCurrentUnit()->whereDate('session_date', today())->distinct('patient_id')->count('patient_id') : 0;
    }

    private function hemodialysisScheduledTodayCount(): int
    {
        return $this->hemodialysisSessionsReady()
            ? HemodialysisSession::query()
                ->forCurrentUnit()
                ->whereDate('session_date', today())
                ->whereIn('status', [HemodialysisSessionStatus::Scheduled->value, HemodialysisSessionStatus::Waiting->value])
                ->count()
            : 0;
    }

    private function hemodialysisInProgressCount(): int
    {
        return $this->hemodialysisSessionsReady() ? HemodialysisSession::query()->forCurrentUnit()->where('status', HemodialysisSessionStatus::InProgress->value)->count() : 0;
    }

    private function hemodialysisCompletedTodayCount(): int
    {
        return $this->hemodialysisSessionsReady() ? HemodialysisSession::query()->forCurrentUnit()->whereDate('session_date', today())->where('status', HemodialysisSessionStatus::Completed->value)->count() : 0;
    }

    private function hemodialysisIncidentCount(): int
    {
        return $this->hemodialysisSessionsReady() ? HemodialysisSession::query()->forCurrentUnit()->where('has_incident', true)->whereDate('session_date', '>=', now()->subDays(7))->count() : 0;
    }

    private function hemodialysisReviewCount(): int
    {
        return $this->hemodialysisSessionsReady() ? HemodialysisSession::query()->forCurrentUnit()->where('requires_medical_review', true)->count() : 0;
    }

    private function hemodialysisRealOccupancy(): float
    {
        $total = $this->dialysisStationCount();

        return $total > 0 ? round(($this->hemodialysisInProgressCount() / $total) * 100, 1) : 0;
    }

    private function hemodialysisMachinesInUseCount(): int
    {
        return $this->hemodialysisSessionsReady() ? HemodialysisSession::query()->forCurrentUnit()->where('status', HemodialysisSessionStatus::InProgress->value)->whereNotNull('machine_id')->distinct('machine_id')->count('machine_id') : 0;
    }

    private function currentDialysisPrescriptionCount(): int
    {
        return $this->dialysisPrescriptionsReady() ? DialysisPrescription::query()->forCurrentUnit()->current()->active()->distinct('patient_id')->count('patient_id') : 0;
    }

    private function expiredDialysisPrescriptionCount(): int
    {
        return $this->dialysisPrescriptionsReady() ? DialysisPrescription::query()->forCurrentUnit()->expired()->count() : 0;
    }

    private function sessionsWithoutPrescriptionCount(): int
    {
        return $this->dialysisPrescriptionsReady() ? HemodialysisSession::query()->forCurrentUnit()->whereDate('session_date', today())->whereDoesntHave('sessionPrescription')->count() : 0;
    }

    private function recentPrescriptionOverrideCount(): int
    {
        return $this->dialysisPrescriptionsReady() ? HemodialysisSessionPrescription::query()->forCurrentUnit()->where('has_overrides', true)->where('applied_at', '>=', now()->subDays(7))->count() : 0;
    }

    private function dialysisPrescriptionReviewCount(): int
    {
        return $this->dialysisPrescriptionsReady() ? DialysisPrescription::query()->forCurrentUnit()->requiringReview()->count() : 0;
    }

    private function monitoringReady(): bool
    {
        try {
            return Schema::hasTable('hemodialysis_monitoring_alerts') && Schema::hasTable('hemodialysis_session_live_snapshots');
        } catch (\Throwable) {
            return false;
        }
    }

    private function monitoringSessionsCount(): int
    {
        return $this->monitoringReady() ? HemodialysisSession::query()->forCurrentUnit()->where('status', HemodialysisSessionStatus::InProgress->value)->whereHas('liveSnapshots')->count() : 0;
    }

    private function monitoringOpenAlertsCount(): int
    {
        return $this->monitoringReady() ? HemodialysisMonitoringAlert::query()->forCurrentUnit()->open()->count() : 0;
    }

    private function monitoringCriticalAlertsCount(): int
    {
        return $this->monitoringReady() ? HemodialysisMonitoringAlert::query()->forCurrentUnit()->open()->critical()->count() : 0;
    }

    private function monitoringPrescriptionDeviationCount(): int
    {
        return $this->monitoringReady() && Schema::hasColumn('hemodialysis_session_measurements', 'prescription_deviation') ? HemodialysisSessionMeasurement::query()->forCurrentUnit()->where('prescription_deviation', true)->where('measured_at', '>=', now()->subDay())->count() : 0;
    }

    private function monitoringMachinesAlarmCount(): int
    {
        return $this->monitoringReady() ? HemodialysisMonitoringAlert::query()->forCurrentUnit()->open()->where('alert_type', 'machine_alarm')->distinct('machine_id')->count('machine_id') : 0;
    }

    private function nursingChecklistsReady(): bool
    {
        try {
            return Schema::hasTable('nursing_checklist_runs') && Schema::hasTable('nursing_checklist_run_items');
        } catch (\Throwable) {
            return false;
        }
    }

    private function nursingChecklistPendingCount(): int
    {
        return $this->nursingChecklistsReady()
            ? NursingChecklistRun::query()->forCurrentUnit()->whereIn('status', [NursingChecklistRunStatus::Pending->value, NursingChecklistRunStatus::InProgress->value])->count()
            : 0;
    }

    private function nursingChecklistBlockedCount(): int
    {
        return $this->nursingChecklistsReady() ? NursingChecklistRun::query()->forCurrentUnit()->where('status', NursingChecklistRunStatus::Blocked->value)->count() : 0;
    }

    private function nursingChecklistCriticalFailureCount(): int
    {
        return $this->nursingChecklistsReady()
            ? NursingChecklistRun::query()->forCurrentUnit()->whereHas('runItems', fn ($query) => $query->where('status', NursingChecklistItemStatus::Failed->value)->whereHas('templateItem', fn ($query) => $query->where('blocks_completion', true)))->count()
            : 0;
    }

    private function sessionsWaitingChecklistCount(): int
    {
        if (! $this->nursingChecklistsReady()) {
            return 0;
        }

        return HemodialysisSession::query()
            ->forCurrentUnit()
            ->whereDate('session_date', today())
            ->whereIn('status', [HemodialysisSessionStatus::Scheduled->value, HemodialysisSessionStatus::Waiting->value])
            ->whereDoesntHave('nursingChecklistRuns', fn ($query) => $query->where('status', NursingChecklistRunStatus::Completed->value)->whereHas('template', fn ($query) => $query->where('checklist_type', 'pre_dialysis')))
            ->count();
    }

    private function nursingChecklistCompletedInShiftCount(): int
    {
        return $this->nursingChecklistsReady()
            ? NursingChecklistRun::query()->forCurrentUnit()->where('status', NursingChecklistRunStatus::Completed->value)->where('completed_at', '>=', now()->subHours(8))->count()
            : 0;
    }

    private function hdScheduleReady(): bool
    {
        try {
            return Schema::hasTable('hemodialysis_schedule_occurrences');
        } catch (\Throwable) {
            return false;
        }
    }

    private function hdScheduleTodayCount(): int
    {
        return $this->hdScheduleReady() ? HemodialysisScheduleOccurrence::query()->forCurrentUnit()->whereDate('occurrence_date', today())->whereNotIn('status', ['cancelled', 'missed'])->count() : 0;
    }

    private function hdScheduleUrgentCount(): int
    {
        return $this->hdScheduleReady() ? HemodialysisScheduleOccurrence::query()->forCurrentUnit()->whereDate('occurrence_date', today())->where('occurrence_type', 'urgent')->whereNotIn('status', ['cancelled', 'missed'])->count() : 0;
    }

    private function hdScheduleBlockCount(): int
    {
        return $this->hdScheduleReady() ? HemodialysisScheduleBlock::query()->forCurrentUnit()->where('active', true)->where('starts_at', '<=', now())->where('ends_at', '>=', now())->count() : 0;
    }

    private function professionalsReady(): bool
    {
        try {
            return Schema::hasTable('healthcare_professionals') && Schema::hasTable('professional_unit_assignments');
        } catch (\Throwable) {
            return false;
        }
    }

    private function activeProfessionalCount(?string $type = null): int
    {
        return $this->professionalsReady() ? HealthcareProfessional::query()->active()->when($type, fn ($query) => $query->where('professional_type', $type))->when(session('current_unit_id'), fn ($query, $unitId) => $query->whereHas('unitAssignments', fn ($assignment) => $assignment->active()->where('unit_id', $unitId)))->count() : 0;
    }

    private function activeNursingCount(): int
    {
        return $this->professionalsReady() ? HealthcareProfessional::query()->active()->whereIn('professional_type', ['nurse', 'nursing_technician'])->when(session('current_unit_id'), fn ($query, $unitId) => $query->whereHas('unitAssignments', fn ($assignment) => $assignment->active()->where('unit_id', $unitId)))->count() : 0;
    }

    private function restrictedProfessionalCount(): int
    {
        return $this->professionalsReady() ? HealthcareProfessional::query()->where(fn ($query) => $query->where('active', false)->orWhereIn('professional_status', ['inactive', 'suspended']))->count() : 0;
    }

    private function expiringProfessionalAssignmentCount(): int
    {
        return $this->professionalsReady() ? ProfessionalUnitAssignment::query()->forCurrentUnit()->where('active', true)->whereBetween('ends_at', [now(), now()->addDays(30)])->count() : 0;
    }

    private function rostersReady(): bool
    {
        try {
            return Schema::hasTable('professional_roster_shifts') && Schema::hasTable('professional_shift_attendance_records');
        } catch (\Throwable) {
            return false;
        }
    }

    private function rosterShiftsTodayCount(): int
    {
        return $this->rostersReady() ? ProfessionalRosterShift::query()->forCurrentUnit()->whereDate('shift_date', today())->count() : 0;
    }

    private function rosterOnDutyCount(): int
    {
        return $this->rostersReady() ? ProfessionalRosterShift::query()->forCurrentUnit()->active()->where('starts_at', '<=', now())->where('ends_at', '>=', now())->distinct('professional_id')->count('professional_id') : 0;
    }

    private function rosterPendingSwapsCount(): int
    {
        return $this->rostersReady() ? ProfessionalShiftSwapRequest::query()->forCurrentUnit()->where('status', 'requested')->count() : 0;
    }

    private function rosterRecentAbsencesCount(): int
    {
        return $this->rostersReady() ? ProfessionalShiftAttendanceRecord::query()->forCurrentUnit()->whereIn('status', ['absent', 'justified_absence'])->where('created_at', '>=', now()->subDays(7))->count() : 0;
    }

    private function rosterWeeklyWorkedMinutes(): int
    {
        return $this->rostersReady() ? (int) ProfessionalShiftAttendanceRecord::query()->forCurrentUnit()->whereBetween('expected_start_at', [now()->startOfWeek(), now()->endOfWeek()])->sum('worked_minutes') : 0;
    }

    private function schedulingReady(): bool
    {
        try {
            return Schema::hasTable('scheduling_conflicts') && Schema::hasTable('scheduling_suggestions');
        } catch (\Throwable) {
            return false;
        }
    }

    private function schedulingOpenConflictsCount(): int
    {
        return $this->schedulingReady() ? SchedulingConflict::query()->forCurrentUnit()->where('status', SchedulingConflictStatus::Open->value)->count() : 0;
    }

    private function schedulingCriticalConflictsCount(): int
    {
        return $this->schedulingReady() ? SchedulingConflict::query()->forCurrentUnit()->where('status', SchedulingConflictStatus::Open->value)->where('severity', SchedulingSeverity::Critical->value)->count() : 0;
    }

    private function schedulingPendingSuggestionsCount(): int
    {
        return $this->schedulingReady() ? SchedulingSuggestion::query()->forCurrentUnit()->where('status', SchedulingSuggestionStatus::Generated->value)->count() : 0;
    }

    private function schedulingRecentOverridesCount(): int
    {
        return $this->schedulingReady() ? SchedulingConflict::query()->forCurrentUnit()->where('status', SchedulingConflictStatus::Overridden->value)->where('resolved_at', '>=', now()->subDays(7))->count() : 0;
    }
}
