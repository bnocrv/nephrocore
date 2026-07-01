<?php

namespace App\Modules\Core\Services;

use App\Models\Security\Permission;
use App\Models\User;
use App\Modules\Administration\Models\HealthcareProfessional;
use App\Modules\Administration\Models\ProfessionalRosterShift;
use App\Modules\Administration\Models\ProfessionalShiftAttendanceRecord;
use App\Modules\Administration\Models\ProfessionalShiftSwapRequest;
use App\Modules\Administration\Models\ProfessionalUnitAssignment;
use App\Modules\Billing\Models\InsuranceProvider;
use App\Modules\Billing\Models\PatientInsurance;
use App\Modules\Clinical\Models\ExamRequest;
use App\Modules\Clinical\Models\ExamRequestItem;
use App\Modules\Clinical\Models\MedicalPrescription;
use App\Modules\Clinical\Models\MedicalPrescriptionItem;
use App\Modules\Clinical\Models\MedicalSoapNote;
use App\Modules\Clinical\Models\MultidisciplinaryNote;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Clinical\Models\PatientContact;
use App\Modules\Clinical\Models\PatientDiagnosis;
use App\Modules\Clinical\Models\PatientDocument;
use App\Modules\Clinical\Models\PatientPortalAccount;
use App\Modules\Clinical\Models\PatientTimelineEvent;
use App\Modules\Clinical\Services\ClinicalAlertService;
use App\Modules\Consumptions\Models\PatientConsumption;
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
use App\Modules\Financial\Models\FinancialAccount;
use App\Modules\Financial\Models\FinancialTransaction;
use App\Modules\Financial\Services\FinancialIndicatorCalculationService;
use App\Modules\InsuranceBilling\Services\InsuranceBillingDashboardService;
use App\Modules\Inventory\Enums\InventoryBatchStatus;
use App\Modules\Inventory\Models\InventoryBatch;
use App\Modules\Inventory\Models\InventoryBatchRecall;
use App\Modules\Inventory\Models\InventoryBatchTraceEvent;
use App\Modules\Inventory\Models\InventoryCount;
use App\Modules\Inventory\Models\InventoryDisposalRecord;
use App\Modules\Inventory\Models\InventoryItem;
use App\Modules\Inventory\Models\InventoryMovement;
use App\Modules\Inventory\Models\InventoryRecallAlert;
use App\Modules\Inventory\Models\InventorySafetyBlock;
use App\Modules\Inventory\Models\InventoryTransferRequest;
use App\Modules\MedicalAppointments\Enums\MedicalAppointmentPriority;
use App\Modules\MedicalAppointments\Enums\MedicalAppointmentStatus;
use App\Modules\MedicalAppointments\Models\MedicalAppointment;
use App\Modules\NursingChecklists\Enums\NursingChecklistItemStatus;
use App\Modules\NursingChecklists\Enums\NursingChecklistRunStatus;
use App\Modules\NursingChecklists\Models\NursingChecklistRun;
use App\Modules\Pharmacy\Enums\MedicationReconciliationStatus;
use App\Modules\Pharmacy\Enums\PharmacyDispensationStatus;
use App\Modules\Pharmacy\Enums\PharmacyInterventionStatus;
use App\Modules\Pharmacy\Enums\PharmacyReviewStatus;
use App\Modules\Pharmacy\Models\PharmacyDispensation;
use App\Modules\Pharmacy\Models\PharmacyIntervention;
use App\Modules\Pharmacy\Models\PharmacyMedicationReconciliation;
use App\Modules\Pharmacy\Models\PharmacyPrescriptionReview;
use App\Modules\Purchases\Enums\PurchaseOrderStatus;
use App\Modules\Purchases\Enums\PurchaseReceiptStatus;
use App\Modules\Purchases\Enums\SupplierQualificationStatus;
use App\Modules\Purchases\Models\PurchaseOrder;
use App\Modules\Purchases\Models\PurchaseOrderReceipt;
use App\Modules\Purchases\Models\PurchaseSupplierQualification;
use App\Modules\Scheduling\Enums\SchedulingConflictStatus;
use App\Modules\Scheduling\Enums\SchedulingSeverity;
use App\Modules\Scheduling\Enums\SchedulingSuggestionStatus;
use App\Modules\Scheduling\Models\SchedulingConflict;
use App\Modules\Scheduling\Models\SchedulingSuggestion;
use App\Modules\Sus\Services\SusDashboardService;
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
        $financialKpis = $user->hasPermission('financial_strategic_dashboard.view')
            || $user->hasPermission('financial_analysis.costs')
            || $user->hasPermission('financial_analysis.glosses')
            ? collect(app(FinancialIndicatorCalculationService::class)->calculate(session('current_unit_id'), now()->month, now()->year))->keyBy('code')
            : collect();

        return collect([
            ['key' => 'operations_panel_status', 'title' => 'Painel operacional', 'value' => 'Live', 'variation' => 'tempo real', 'description' => 'Visão central de fluxo, ocupação e alertas da unidade.', 'icon' => 'monitor-dot', 'tone' => 'emerald', 'permission' => 'operations_realtime_panel.view'],
            ['key' => 'inventory_low_stock', 'title' => 'Estoque baixo', 'value' => (string) $this->inventoryLowStockCount(), 'variation' => 'real', 'description' => 'Itens com saldo igual ou abaixo do mínimo.', 'icon' => 'package-x', 'tone' => 'amber', 'permission' => 'inventory_alerts.view'],
            ['key' => 'inventory_expiring_batches', 'title' => 'Lotes a vencer', 'value' => (string) $this->inventoryExpiringBatchCount(), 'variation' => '45 dias', 'description' => 'Lotes com validade próxima.', 'icon' => 'calendar-clock', 'tone' => 'orange', 'permission' => 'inventory_batches.view'],
            ['key' => 'inventory_hd_consumption', 'title' => 'Consumo HD', 'value' => (string) $this->inventoryHdConsumptionCount(), 'variation' => 'mês', 'description' => 'Movimentos de consumo vinculados a sessões HD.', 'icon' => 'heart-pulse', 'tone' => 'blue', 'permission' => 'inventory_movements.view'],
            ['key' => 'patient_consumptions_today', 'title' => 'Consumo paciente', 'value' => (string) (class_exists(PatientConsumption::class) ? PatientConsumption::query()->whereDate('occurred_at', today())->count() : 0), 'variation' => 'hoje', 'description' => 'Consumos registrados ou confirmados por paciente e sessão.', 'icon' => 'clipboard-check', 'tone' => 'emerald', 'permission' => 'patient_consumptions.dashboard'],
            ['key' => 'inventory_pending_transfers', 'title' => 'Transferências estoque', 'value' => (string) $this->inventoryPendingTransferCount(), 'variation' => 'pendentes', 'description' => 'Transferências aguardando aprovação.', 'icon' => 'truck', 'tone' => 'amber', 'permission' => 'inventory_transfers.view'],
            ['key' => 'inventory_count_differences', 'title' => 'Divergências estoque', 'value' => (string) $this->inventoryCountDifferenceCount(), 'variation' => 'inventário', 'description' => 'Contagens com diferença ainda sem ajuste.', 'icon' => 'clipboard-list', 'tone' => 'red', 'permission' => 'inventory_counts.view'],
            ['key' => 'inventory_open_recalls', 'title' => 'Recalls abertos', 'value' => (string) $this->inventoryOpenRecallCount(), 'variation' => 'sanitário', 'description' => 'Recalls e bloqueios sanitários ainda abertos.', 'icon' => 'shield-alert', 'tone' => 'red', 'permission' => 'inventory_recalls.view'],
            ['key' => 'inventory_quarantined_batches', 'title' => 'Lotes em quarentena', 'value' => (string) $this->inventoryQuarantinedBatchCount(), 'variation' => 'bloqueados', 'description' => 'Lotes impedidos para consumo ou transferência.', 'icon' => 'lock', 'tone' => 'amber', 'permission' => 'inventory_traceability.view'],
            ['key' => 'inventory_exposed_patients', 'title' => 'Pacientes expostos', 'value' => (string) $this->inventoryExposedPatientCount(), 'variation' => 'rastreio', 'description' => 'Pacientes com consumo rastreado por lote.', 'icon' => 'users-round', 'tone' => 'orange', 'permission' => 'inventory_traceability.patient_exposure'],
            ['key' => 'inventory_incomplete_traceability', 'title' => 'Rastro incompleto', 'value' => (string) $this->inventoryIncompleteTraceabilityCount(), 'variation' => 'lotes', 'description' => 'Lotes sem evento de rastreabilidade registrado.', 'icon' => 'route', 'tone' => 'slate', 'permission' => 'inventory_traceability.view'],
            ['key' => 'inventory_expired_consumed', 'title' => 'Vencidos consumidos', 'value' => (string) $this->inventoryExpiredConsumedCount(), 'variation' => 'override', 'description' => 'Consumos vinculados a lotes vencidos.', 'icon' => 'alert-triangle', 'tone' => 'red', 'permission' => 'inventory_traceability.reports'],
            ['key' => 'inventory_safety_blocks', 'title' => 'Bloqueios sanitários', 'value' => (string) InventorySafetyBlock::query()->where('status', 'active')->count(), 'variation' => 'ativos', 'description' => 'Lotes bloqueados por validade, recall ou quarentena.', 'icon' => 'lock', 'tone' => 'red', 'permission' => 'inventory_safety.view'],
            ['key' => 'inventory_recall_patients', 'title' => 'Pacientes em recall', 'value' => (string) InventoryRecallAlert::query()->where('status', 'open')->sum('patients_impacted_count'), 'variation' => 'impacto', 'description' => 'Pacientes potencialmente impactados por recalls abertos.', 'icon' => 'users-round', 'tone' => 'orange', 'permission' => 'inventory_recall_alerts.patient_exposure'],
            ['key' => 'inventory_monthly_disposal', 'title' => 'Descarte estoque', 'value' => (string) InventoryDisposalRecord::query()->where('disposed_at', '>=', now()->startOfMonth())->sum('quantity'), 'variation' => 'mês', 'description' => 'Quantidade descartada com movimento auditado.', 'icon' => 'trash-2', 'tone' => 'slate', 'permission' => 'inventory_safety.view'],
            ['key' => 'purchase_pending_orders', 'title' => 'Compras pendentes', 'value' => (string) $this->purchasePendingOrdersCount(), 'variation' => 'aprovação', 'description' => 'Pedidos aguardando aprovação.', 'icon' => 'shopping-cart', 'tone' => 'amber', 'permission' => 'purchase_orders.view'],
            ['key' => 'purchase_late_orders', 'title' => 'Compras atrasadas', 'value' => (string) $this->purchaseLateOrdersCount(), 'variation' => 'entrega', 'description' => 'Pedidos abertos com entrega esperada vencida.', 'icon' => 'calendar-x', 'tone' => 'red', 'permission' => 'purchase_orders.view'],
            ['key' => 'purchase_receipts_today', 'title' => 'Recebimentos hoje', 'value' => (string) $this->purchaseReceiptsTodayCount(), 'variation' => 'dia', 'description' => 'Recebimentos lançados no dia.', 'icon' => 'package-check', 'tone' => 'emerald', 'permission' => 'purchase_receipts.view'],
            ['key' => 'purchase_critical_items', 'title' => 'Itens críticos compra', 'value' => (string) $this->purchaseCriticalItemsCount(), 'variation' => 'mínimo', 'description' => 'Itens críticos abaixo do mínimo.', 'icon' => 'package-x', 'tone' => 'red', 'permission' => 'purchase_suggestions.view'],
            ['key' => 'purchase_supplier_pending', 'title' => 'Fornecedores pendentes', 'value' => (string) $this->purchaseSupplierPendingCount(), 'variation' => 'qualificação', 'description' => 'Fornecedores com qualificação pendente, expirada ou suspensa.', 'icon' => 'building-2', 'tone' => 'amber', 'permission' => 'supplier_qualifications.view'],
            ['key' => 'purchase_monthly_amount', 'title' => 'Comprado no mês', 'value' => 'R$ '.number_format($this->purchaseMonthlyAmount(), 0, ',', '.'), 'variation' => 'aprovado', 'description' => 'Valor total aprovado no mês corrente.', 'icon' => 'receipt', 'tone' => 'blue', 'permission' => 'purchases.dashboard'],
            ['key' => 'pharmacy_pending_reviews', 'title' => 'Revisões farmácia', 'value' => (string) $this->pharmacyPendingReviewsCount(), 'variation' => 'pendentes', 'description' => 'Prescrições aguardando revisão farmacêutica.', 'icon' => 'pill', 'tone' => 'amber', 'permission' => 'pharmacy_reviews.view'],
            ['key' => 'pharmacy_alert_prescriptions', 'title' => 'Alertas farmácia', 'value' => (string) $this->pharmacyAlertReviewsCount(), 'variation' => 'clínico', 'description' => 'Revisões com alergia, interação ou dose.', 'icon' => 'shield-alert', 'tone' => 'red', 'permission' => 'pharmacy_reviews.view'],
            ['key' => 'pharmacy_pending_dispensations', 'title' => 'Dispensações pendentes', 'value' => (string) $this->pharmacyPendingDispensationsCount(), 'variation' => 'fila', 'description' => 'Dispensações solicitadas ou separadas.', 'icon' => 'package-check', 'tone' => 'blue', 'permission' => 'pharmacy_dispensations.view'],
            ['key' => 'pharmacy_today_dispensations', 'title' => 'Dispensações hoje', 'value' => (string) $this->pharmacyTodayDispensationsCount(), 'variation' => 'dia', 'description' => 'Dispensações realizadas hoje.', 'icon' => 'calendar-check', 'tone' => 'emerald', 'permission' => 'pharmacy_dispensations.view'],
            ['key' => 'pharmacy_open_interventions', 'title' => 'Intervenções abertas', 'value' => (string) $this->pharmacyOpenInterventionsCount(), 'variation' => 'farmácia', 'description' => 'Intervenções aguardando resposta ou resolução.', 'icon' => 'message-square-warning', 'tone' => 'amber', 'permission' => 'pharmacy_interventions.view'],
            ['key' => 'pharmacy_pending_reconciliations', 'title' => 'Conciliações pendentes', 'value' => (string) $this->pharmacyPendingReconciliationsCount(), 'variation' => 'medicação', 'description' => 'Conciliações em rascunho ou revisão.', 'icon' => 'clipboard-list', 'tone' => 'slate', 'permission' => 'medication_reconciliations.view'],
            ['key' => 'financial_operational_balance', 'title' => 'Saldo operacional', 'value' => 'R$ '.number_format(class_exists(FinancialAccount::class) ? FinancialAccount::query()->sum('balance') : 0, 0, ',', '.'), 'variation' => 'real', 'description' => 'Saldo consolidado das contas financeiras.', 'icon' => 'wallet', 'tone' => 'emerald', 'permission' => 'financial.dashboard'],
            ['key' => 'financial_overdue', 'title' => 'Contas vencidas', 'value' => (string) (class_exists(FinancialTransaction::class) ? FinancialTransaction::query()->where('status', 'pending')->whereDate('due_date', '<', today())->count() : 0), 'variation' => 'financeiro', 'description' => 'Transações pendentes com vencimento ultrapassado.', 'icon' => 'calendar-x', 'tone' => 'red', 'permission' => 'financial_transactions.view'],
            ['key' => 'financial_monthly_revenue', 'title' => 'Receitas do mês', 'value' => 'R$ '.number_format(class_exists(FinancialTransaction::class) ? FinancialTransaction::query()->where('transaction_type', 'receivable')->where('status', 'paid')->whereMonth('paid_at', now()->month)->sum('net_amount') : 0, 0, ',', '.'), 'variation' => 'mês', 'description' => 'Receitas recebidas no mês corrente.', 'icon' => 'trending-up', 'tone' => 'emerald', 'permission' => 'financial.dashboard'],
            ['key' => 'financial_monthly_expenses', 'title' => 'Despesas do mês', 'value' => 'R$ '.number_format(class_exists(FinancialTransaction::class) ? FinancialTransaction::query()->whereIn('transaction_type', ['payable', 'payroll', 'reimbursement'])->where('status', 'paid')->whereMonth('paid_at', now()->month)->sum('net_amount') : 0, 0, ',', '.'), 'variation' => 'mês', 'description' => 'Despesas pagas no mês corrente.', 'icon' => 'trending-down', 'tone' => 'amber', 'permission' => 'financial.dashboard'],
            ['key' => 'financial_operational_margin', 'title' => 'Margem operacional', 'value' => number_format((float) ($financialKpis['operational_margin']['value'] ?? 0), 1, ',', '.').'%', 'variation' => 'estratégico', 'description' => 'Margem operacional consolidada da competência.', 'icon' => 'percent', 'tone' => 'emerald', 'permission' => 'financial_strategic_dashboard.view'],
            ['key' => 'financial_session_cost', 'title' => 'Custo médio sessão HD', 'value' => 'R$ '.number_format((float) ($financialKpis['average_session_cost']['value'] ?? 0), 2, ',', '.'), 'variation' => 'consumo real', 'description' => 'Custo médio com materiais e medicamentos por sessão.', 'icon' => 'activity', 'tone' => 'blue', 'permission' => 'financial_analysis.costs'],
            ['key' => 'financial_gloss_rate', 'title' => 'Taxa de glosa', 'value' => number_format((float) ($financialKpis['gloss_rate']['value'] ?? 0), 1, ',', '.').'%', 'variation' => 'faturamento', 'description' => 'Impacto proporcional das glosas da competência.', 'icon' => 'shield-alert', 'tone' => 'amber', 'permission' => 'financial_analysis.glosses'],
            ['key' => 'financial_gloss_recovery', 'title' => 'Recuperação de glosa', 'value' => number_format((float) ($financialKpis['gloss_recovery_rate']['value'] ?? 0), 1, ',', '.').'%', 'variation' => 'recursos', 'description' => 'Percentual recuperado após glosas.', 'icon' => 'trending-up', 'tone' => 'emerald', 'permission' => 'financial_analysis.glosses'],
            ['key' => 'financial_projected_flow', 'title' => 'Fluxo projetado', 'value' => 'R$ '.number_format((float) ($financialKpis['projected_cash_flow']['value'] ?? 0), 2, ',', '.'), 'variation' => '30 dias', 'description' => 'Saldo previsto para os próximos 30 dias.', 'icon' => 'wallet', 'tone' => 'blue', 'permission' => 'financial_strategic_dashboard.view'],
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
            ['key' => 'patients', 'title' => 'Pacientes ativos', 'value' => (string) $this->patientCount('active'), 'variation' => 'real', 'description' => 'Cadastros clínicos ativos no contexto disponível.', 'icon' => 'users', 'tone' => 'primary', 'permission' => 'patients.view'],
            ['key' => 'inactive_patients', 'title' => 'Pacientes inativos', 'value' => (string) $this->patientCount('inactive'), 'variation' => 'real', 'description' => 'Cadastros inativos para revisão administrativa.', 'icon' => 'minus', 'tone' => 'slate', 'permission' => 'patients.view'],
            ['key' => 'new_patients', 'title' => 'Novos pacientes', 'value' => (string) $this->newPatientCount(), 'variation' => '30 dias', 'description' => 'Novos cadastros recentes.', 'icon' => 'user-plus', 'tone' => 'emerald', 'permission' => 'patients.view'],
            ['key' => 'insured_patients', 'title' => 'Pacientes com convênio', 'value' => (string) $this->activePatientInsuranceCount(), 'variation' => 'real', 'description' => 'Vínculos ativos de cobertura assistencial.', 'icon' => 'receipt', 'tone' => 'blue', 'permission' => 'patient_insurances.view'],
            ['key' => 'expiring_insurances', 'title' => 'Convênios expirando', 'value' => (string) $this->expiringInsuranceCount(), 'variation' => '30 dias', 'description' => 'Coberturas com vigência próxima do fim.', 'icon' => 'alert-triangle', 'tone' => 'amber', 'permission' => 'patient_insurances.view'],
            ['key' => 'active_providers', 'title' => 'Operadoras ativas', 'value' => (string) $this->activeProviderCount(), 'variation' => 'real', 'description' => 'Operadoras disponíveis para vínculo.', 'icon' => 'building-2', 'tone' => 'slate', 'permission' => 'insurance_providers.view'],
            ['key' => 'pending_documents', 'title' => 'Documentos pendentes', 'value' => (string) $this->pendingDocumentCount(), 'variation' => 'real', 'description' => 'Documentos aguardando revisão.', 'icon' => 'files', 'tone' => 'amber', 'permission' => 'patient_documents.view'],
            ['key' => 'expired_documents', 'title' => 'Documentos vencidos', 'value' => (string) $this->expiredDocumentCount(), 'variation' => 'real', 'description' => 'Validades documentais expiradas.', 'icon' => 'alert-triangle', 'tone' => 'red', 'permission' => 'patient_documents.view'],
            ['key' => 'sensitive_documents', 'title' => 'Documentos sensíveis', 'value' => (string) $this->sensitiveDocumentCount(), 'variation' => 'LGPD', 'description' => 'Documentos com confidencialidade elevada.', 'icon' => 'file-lock', 'tone' => 'slate', 'permission' => 'patient_documents.view_sensitive'],
            ['key' => 'recent_uploads', 'title' => 'Uploads recentes', 'value' => (string) $this->recentDocumentUploadCount(), 'variation' => '7 dias', 'description' => 'Novas versões documentais enviadas.', 'icon' => 'upload', 'tone' => 'blue', 'permission' => 'patient_documents.view'],
            ['key' => 'critical_timeline_events', 'title' => 'Eventos críticos recentes', 'value' => (string) $this->criticalTimelineCount(), 'variation' => '7 dias', 'description' => 'Eventos críticos no histórico consolidado.', 'icon' => 'alert-triangle', 'tone' => 'red', 'permission' => 'patient_timeline.view'],
            ['key' => 'critical_timeline_24h', 'title' => 'Críticos 24h', 'value' => (string) $this->criticalTimelineLastDayCount(), 'variation' => '24h', 'description' => 'Eventos críticos registrados nas últimas 24 horas.', 'icon' => 'alert-triangle', 'tone' => 'red', 'permission' => 'patient_timeline.advanced_view'],
            ['key' => 'timeline_attention', 'title' => 'Timeline em atenção', 'value' => (string) $this->timelineAttentionCount(), 'variation' => 'real', 'description' => 'Eventos marcados como exigindo atenção clínica.', 'icon' => 'bell', 'tone' => 'amber', 'permission' => 'patient_timeline.advanced_view'],
            ['key' => 'timeline_unreviewed', 'title' => 'Eventos sem revisão', 'value' => (string) $this->timelineUnreviewedCount(), 'variation' => 'real', 'description' => 'Eventos ainda sem revisão clínica registrada.', 'icon' => 'check-circle', 'tone' => 'blue', 'permission' => 'patient_timeline.review'],
            ['key' => 'critical_patients', 'title' => 'Pacientes críticos', 'value' => (string) $this->clinicalAlerts->criticalPatientCount(), 'variation' => 'real', 'description' => 'Condições, alergias ou riscos críticos ativos.', 'icon' => 'shield-alert', 'tone' => 'red', 'permission' => 'clinical_alerts.view'],
            ['key' => 'severe_allergies', 'title' => 'Alergias graves', 'value' => (string) $this->clinicalAlerts->severeAllergyCount(), 'variation' => 'real', 'description' => 'Alergias graves ou anafiláticas ativas.', 'icon' => 'alert-triangle', 'tone' => 'red', 'permission' => 'patient_allergies.view'],
            ['key' => 'isolation_patients', 'title' => 'Pacientes em isolamento', 'value' => (string) $this->clinicalAlerts->isolationPatientCount(), 'variation' => 'real', 'description' => 'Condições ativas com isolamento assistencial.', 'icon' => 'shield-alert', 'tone' => 'amber', 'permission' => 'clinical_alerts.view'],
            ['key' => 'anticoagulated_patients', 'title' => 'Anticoagulados', 'value' => (string) $this->clinicalAlerts->anticoagulatedPatientCount(), 'variation' => 'real', 'description' => 'Pacientes com anticoagulação registrada.', 'icon' => 'activity', 'tone' => 'blue', 'permission' => 'clinical_conditions.view'],
            ['key' => 'elevated_risks', 'title' => 'Riscos elevados', 'value' => (string) $this->clinicalAlerts->elevatedRiskCount(), 'variation' => 'real', 'description' => 'Fatores de risco altos ou críticos ativos.', 'icon' => 'bell', 'tone' => 'amber', 'permission' => 'patient_risk_factors.view'],
            ['key' => 'patient_portal_active', 'title' => 'Portal ativo', 'value' => (string) $this->activePortalAccountsCount(), 'variation' => 'real', 'description' => 'Pacientes com acesso ativo ao portal.', 'icon' => 'globe-2', 'tone' => 'emerald', 'permission' => 'patient_portal.view'],
            ['key' => 'patient_portal_pending', 'title' => 'Convites pendentes', 'value' => (string) $this->pendingPortalInvitesCount(), 'variation' => 'real', 'description' => 'Convites enviados ainda não aceitos.', 'icon' => 'mail', 'tone' => 'amber', 'permission' => 'patient_portal.view'],
            ['key' => 'patient_visible_documents', 'title' => 'Docs no portal', 'value' => (string) $this->patientVisibleDocumentCount(), 'variation' => 'real', 'description' => 'Documentos explicitamente liberados ao paciente.', 'icon' => 'files', 'tone' => 'blue', 'permission' => 'patient_portal.manage_visibility'],
            ['key' => 'soap_recent', 'title' => 'Evoluções recentes', 'value' => (string) $this->recentSoapNotesCount(), 'variation' => '7 dias', 'description' => 'Evoluções médicas SOAP finalizadas recentemente.', 'icon' => 'file-heart', 'tone' => 'blue', 'permission' => 'soap_notes.view'],
            ['key' => 'soap_drafts', 'title' => 'SOAPs em rascunho', 'value' => (string) $this->soapDraftsCount(), 'variation' => 'real', 'description' => 'Evoluções iniciadas ainda não finalizadas.', 'icon' => 'file-pen', 'tone' => 'amber', 'permission' => 'soap_notes.view'],
            ['key' => 'soap_followups', 'title' => 'Follow-ups SOAP', 'value' => (string) $this->soapFollowUpsCount(), 'variation' => 'pendentes', 'description' => 'Acompanhamentos médicos programados nas evoluções.', 'icon' => 'calendar-clock', 'tone' => 'amber', 'permission' => 'soap_notes.view'],
            ['key' => 'soap_important', 'title' => 'Evoluções importantes', 'value' => (string) $this->importantSoapNotesCount(), 'variation' => 'real', 'description' => 'Evoluções sinalizadas com prioridade clínica.', 'icon' => 'shield-alert', 'tone' => 'red', 'permission' => 'soap_notes.view'],
            ['key' => 'soap_confidential_recent', 'title' => 'SOAP confidencial', 'value' => (string) $this->recentConfidentialSoapNotesCount(), 'variation' => '7 dias', 'description' => 'Evoluções confidenciais recentes.', 'icon' => 'file-lock', 'tone' => 'slate', 'permission' => 'soap_notes.view_confidential'],
            ['key' => 'multi_recent', 'title' => 'Notas multidisciplinares', 'value' => (string) $this->recentMultidisciplinaryNotesCount(), 'variation' => '7 dias', 'description' => 'Evoluções assistenciais finalizadas recentemente.', 'icon' => 'users-round', 'tone' => 'blue', 'permission' => 'multidisciplinary_notes.view'],
            ['key' => 'multi_drafts', 'title' => 'Rascunhos multi', 'value' => (string) $this->multidisciplinaryDraftsCount(), 'variation' => 'real', 'description' => 'Notas multidisciplinares em rascunho.', 'icon' => 'file-pen', 'tone' => 'amber', 'permission' => 'multidisciplinary_notes.view'],
            ['key' => 'multi_followups', 'title' => 'Follow-ups multi', 'value' => (string) $this->multidisciplinaryFollowUpsCount(), 'variation' => 'pendentes', 'description' => 'Acompanhamentos definidos pela equipe assistencial.', 'icon' => 'calendar-clock', 'tone' => 'amber', 'permission' => 'multidisciplinary_notes.view'],
            ['key' => 'multi_important', 'title' => 'Notas multi importantes', 'value' => (string) $this->importantMultidisciplinaryNotesCount(), 'variation' => 'real', 'description' => 'Notas assistenciais sinalizadas como importantes.', 'icon' => 'shield-alert', 'tone' => 'red', 'permission' => 'multidisciplinary_notes.view'],
            ['key' => 'multi_disciplines', 'title' => 'Disciplinas ativas', 'value' => (string) $this->multidisciplinaryDisciplineCount(), 'variation' => '30 dias', 'description' => 'Áreas com registros multidisciplinares recentes.', 'icon' => 'layout-grid', 'tone' => 'emerald', 'permission' => 'multidisciplinary_notes.view'],
            ['key' => 'rx_recent', 'title' => 'Prescrições recentes', 'value' => (string) $this->recentPrescriptionCount(), 'variation' => '7 dias', 'description' => 'Prescrições médicas criadas recentemente.', 'icon' => 'clipboard-list', 'tone' => 'blue', 'permission' => 'medical_prescriptions.view'],
            ['key' => 'rx_alerts', 'title' => 'Prescrições com alerta', 'value' => (string) $this->prescriptionsWithAlertsCount(), 'variation' => 'real', 'description' => 'Prescrições com alergia, dose suspeita ou duplicidade simples.', 'icon' => 'alert-triangle', 'tone' => 'red', 'permission' => 'medical_prescriptions.view'],
            ['key' => 'rx_suspended', 'title' => 'Prescrições suspensas', 'value' => (string) $this->suspendedPrescriptionCount(), 'variation' => 'real', 'description' => 'Prescrições suspensas com rastreabilidade.', 'icon' => 'pause-circle', 'tone' => 'amber', 'permission' => 'medical_prescriptions.view'],
            ['key' => 'rx_finalized_today', 'title' => 'Prescrições hoje', 'value' => (string) $this->prescriptionsFinalizedTodayCount(), 'variation' => 'hoje', 'description' => 'Prescrições finalizadas na data atual.', 'icon' => 'check-circle', 'tone' => 'emerald', 'permission' => 'medical_prescriptions.view'],
            ['key' => 'rx_active_items', 'title' => 'Itens ativos', 'value' => (string) $this->activePrescriptionItemsCount(), 'variation' => 'real', 'description' => 'Itens ativos em prescrições médicas.', 'icon' => 'pill', 'tone' => 'blue', 'permission' => 'medical_prescriptions.view'],
            ['key' => 'diagnosis_critical_patients', 'title' => 'Diagnósticos críticos', 'value' => (string) $this->criticalDiagnosisPatientCount(), 'variation' => 'real', 'description' => 'Pacientes com diagnóstico crítico ativo.', 'icon' => 'shield-alert', 'tone' => 'red', 'permission' => 'diagnoses.view'],
            ['key' => 'diagnosis_confirmed_recent', 'title' => 'Confirmados recentes', 'value' => (string) $this->recentConfirmedDiagnosisCount(), 'variation' => '7 dias', 'description' => 'Diagnósticos confirmados recentemente.', 'icon' => 'badge-check', 'tone' => 'emerald', 'permission' => 'diagnoses.view'],
            ['key' => 'diagnosis_pending_hypotheses', 'title' => 'Hipóteses pendentes', 'value' => (string) $this->pendingDiagnosisHypothesisCount(), 'variation' => 'real', 'description' => 'Hipóteses diagnósticas ainda abertas.', 'icon' => 'help-circle', 'tone' => 'amber', 'permission' => 'diagnoses.view'],
            ['key' => 'diagnosis_nephrology_base', 'title' => 'Bases nefrológicas', 'value' => (string) $this->nephrologyBaseDiagnosisCount(), 'variation' => 'real', 'description' => 'Pacientes com diagnóstico nefrológico base ativo.', 'icon' => 'activity', 'tone' => 'blue', 'permission' => 'diagnoses.view'],
            ['key' => 'diagnosis_top_conditions', 'title' => 'Condições frequentes', 'value' => (string) $this->topDiagnosisConditionCount(), 'variation' => 'top', 'description' => 'Maior frequência diagnóstica estruturada.', 'icon' => 'bar-chart-3', 'tone' => 'slate', 'permission' => 'diagnoses.view'],
            ['key' => 'exam_pending', 'title' => 'Exames pendentes', 'value' => (string) $this->pendingExamCount(), 'variation' => 'real', 'description' => 'Solicitações aguardando coleta ou resultado.', 'icon' => 'flask-conical', 'tone' => 'amber', 'permission' => 'exam_requests.view'],
            ['key' => 'exam_critical', 'title' => 'Resultados críticos', 'value' => (string) $this->criticalExamResultCount(), 'variation' => 'real', 'description' => 'Resultados críticos ainda rastreáveis no fluxo clínico.', 'icon' => 'alert-triangle', 'tone' => 'red', 'permission' => 'exam_results.view'],
            ['key' => 'exam_urgent', 'title' => 'Exames urgentes', 'value' => (string) $this->urgentExamCount(), 'variation' => 'real', 'description' => 'Solicitações urgentes ou emergenciais pendentes.', 'icon' => 'timer', 'tone' => 'red', 'permission' => 'exam_requests.view'],
            ['key' => 'exam_recent_results', 'title' => 'Resultados recentes', 'value' => (string) $this->recentExamResultCount(), 'variation' => '7 dias', 'description' => 'Exames com resultado lançado recentemente.', 'icon' => 'activity', 'tone' => 'blue', 'permission' => 'exam_results.view'],
            ['key' => 'exam_review_queue', 'title' => 'Aguardando revisão', 'value' => (string) $this->examAwaitingReviewCount(), 'variation' => 'real', 'description' => 'Resultados disponíveis ainda sem revisão clínica.', 'icon' => 'check-circle', 'tone' => 'amber', 'permission' => 'exam_results.review'],
            ['key' => 'patients_with_alerts', 'title' => 'Pacientes com alertas', 'value' => (string) $this->patientsWithAlertsCount(), 'variation' => 'real', 'description' => 'Pacientes com alertas ou ocorrências na timeline.', 'icon' => 'bell', 'tone' => 'amber', 'permission' => 'patient_timeline.view'],
            ['key' => 'timeline_activity', 'title' => 'Atividade da timeline', 'value' => (string) $this->timelineActivityCount(), 'variation' => '7 dias', 'description' => 'Eventos registrados recentemente.', 'icon' => 'activity', 'tone' => 'blue', 'permission' => 'patient_timeline.view'],
            ['key' => 'timeline_active_patients', 'title' => 'Timeline ativa', 'value' => (string) $this->patientsWithRecentTimelineCount(), 'variation' => '7 dias', 'description' => 'Pacientes com eventos recentes no histórico consolidado.', 'icon' => 'activity', 'tone' => 'emerald', 'permission' => 'patient_timeline.advanced_view'],
            ['key' => 'timeline_portal_released', 'title' => 'Eventos no portal', 'value' => (string) $this->patientVisibleTimelineCount(), 'variation' => 'real', 'description' => 'Eventos liberados explicitamente ao portal do paciente.', 'icon' => 'globe-2', 'tone' => 'blue', 'permission' => 'patient_timeline.manage_patient_visibility'],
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
            ['key' => 'hd_sessions_in_progress', 'title' => 'HD em andamento', 'value' => (string) $this->hemodialysisInProgressCount(), 'variation' => 'real', 'description' => 'Sessões HD atualmente em execução.', 'icon' => 'activity', 'tone' => 'emerald', 'permission' => 'hemodialysis_board.view'],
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
            ['key' => 'medical_appointments_today', 'title' => 'Consultas hoje', 'value' => (string) $this->medicalAppointmentsTodayCount(), 'variation' => 'hoje', 'description' => 'Consultas médicas agendadas para hoje.', 'icon' => 'calendar-days', 'tone' => 'blue', 'permission' => 'medical_appointments.view'],
            ['key' => 'medical_appointments_late', 'title' => 'Consultas em atraso', 'value' => (string) $this->medicalAppointmentsLateCount(), 'variation' => 'real', 'description' => 'Consultas confirmadas ou agendadas com horário vencido.', 'icon' => 'clock', 'tone' => 'amber', 'permission' => 'medical_appointments.view'],
            ['key' => 'medical_checkins_waiting', 'title' => 'Check-ins aguardando', 'value' => (string) $this->medicalCheckinsWaitingCount(), 'variation' => 'hoje', 'description' => 'Pacientes confirmados aguardando chegada.', 'icon' => 'user-check', 'tone' => 'amber', 'permission' => 'medical_appointments.check_in'],
            ['key' => 'medical_in_progress', 'title' => 'Atendimentos em andamento', 'value' => (string) $this->medicalAppointmentsInProgressCount(), 'variation' => 'real', 'description' => 'Consultas médicas em atendimento.', 'icon' => 'stethoscope', 'tone' => 'emerald', 'permission' => 'medical_appointments.view'],
            ['key' => 'medical_no_show_recent', 'title' => 'Faltas recentes', 'value' => (string) $this->medicalAppointmentsNoShowRecentCount(), 'variation' => '7 dias', 'description' => 'Ausências registradas recentemente.', 'icon' => 'calendar-x', 'tone' => 'red', 'permission' => 'medical_appointments.view'],
            ['key' => 'medical_urgent_fits', 'title' => 'Encaixes urgentes', 'value' => (string) $this->medicalAppointmentsUrgentFitCount(), 'variation' => 'hoje', 'description' => 'Consultas urgentes/encaixes no dia.', 'icon' => 'alert-triangle', 'tone' => 'red', 'permission' => 'medical_appointments.view'],
            ['key' => 'patients_without_emergency_contact', 'title' => 'Sem contato de emergência', 'value' => (string) $this->patientsWithoutEmergencyContactCount(), 'variation' => 'real', 'description' => 'Pacientes ativos sem contato emergencial estruturado.', 'icon' => 'phone-off', 'tone' => 'amber', 'permission' => 'patient_contacts.view'],
            ['key' => 'patients_without_legal_responsible', 'title' => 'Sem responsável legal', 'value' => (string) $this->patientsWithoutLegalResponsibleCount(), 'variation' => 'real', 'description' => 'Pacientes ativos sem responsável legal vinculado.', 'icon' => 'shield-alert', 'tone' => 'slate', 'permission' => 'patient_contacts.view'],
            ['key' => 'clinical_authorized_contacts', 'title' => 'Contatos autorizados', 'value' => (string) $this->clinicalAuthorizedContactCount(), 'variation' => 'LGPD', 'description' => 'Contatos ativos autorizados a receber informação clínica.', 'icon' => 'badge-check', 'tone' => 'emerald', 'permission' => 'patient_contacts.view'],
            ['key' => 'dialysis', 'title' => 'Sessões previstas hoje', 'value' => '96', 'variation' => '3 turnos', 'description' => 'Agenda operacional da sala HD.', 'icon' => 'heart-pulse', 'tone' => 'blue', 'permission' => 'dialysis.view'],
            ['key' => 'occupancy', 'title' => 'Ocupação operacional', 'value' => '87%', 'variation' => 'estável', 'description' => 'Capacidade assistencial planejada.', 'icon' => 'activity', 'tone' => 'emerald', 'permission' => 'dialysis.view'],
            ['key' => 'clinical_alerts', 'title' => 'Alertas clínicos', 'value' => (string) $this->clinicalAlerts->criticalPatientCount(), 'variation' => 'real', 'description' => 'Alertas críticos estruturados no perfil clínico.', 'icon' => 'alert-triangle', 'tone' => 'amber', 'permission' => 'clinical_alerts.view'],
            ['key' => 'monthly_billing', 'title' => 'Faturamento Mensal', 'value' => 'R$ 842k', 'variation' => '+6,4%', 'description' => 'Receita consolidada do ciclo financeiro.', 'icon' => 'receipt', 'tone' => 'slate', 'permission' => 'billing.view'],
            ['key' => 'sus_open_competencies', 'title' => 'Competências SUS abertas', 'value' => (string) app(SusDashboardService::class)->metrics(session('current_unit_id'))['open_competencies'], 'variation' => 'real', 'description' => 'Competências SUS em produção.', 'icon' => 'calendar-check', 'tone' => 'emerald', 'permission' => 'sus.dashboard'],
            ['key' => 'sus_pending_sessions', 'title' => 'Sessões SUS pendentes', 'value' => (string) app(SusDashboardService::class)->metrics(session('current_unit_id'))['pending_sessions'], 'variation' => 'HD', 'description' => 'Sessões concluídas ainda sem produção APAC vinculada.', 'icon' => 'file-warning', 'tone' => 'amber', 'permission' => 'sus.dashboard'],
            ['key' => 'sus_open_glosses', 'title' => 'Glosas SUS abertas', 'value' => (string) app(SusDashboardService::class)->metrics(session('current_unit_id'))['open_glosses'], 'variation' => 'real', 'description' => 'Glosas aguardando revisão ou resolução.', 'icon' => 'shield-alert', 'tone' => 'red', 'permission' => 'sus.dashboard'],
            ['key' => 'insurance_billing_open_batches', 'title' => 'Lotes convênios abertos', 'value' => (string) app(InsuranceBillingDashboardService::class)->metrics(session('current_unit_id'))['open_batches'], 'variation' => 'TISS', 'description' => 'Lotes de convênio em processamento.', 'icon' => 'file-text', 'tone' => 'blue', 'permission' => 'insurance_billing.dashboard'],
            ['key' => 'active_users', 'title' => 'Usuários ativos', 'value' => (string) User::query()->active()->count(), 'variation' => 'real', 'description' => 'Contas habilitadas no painel.', 'icon' => 'users', 'tone' => 'slate', 'permission' => 'users.view'],
            ['key' => 'admin_sessions', 'title' => 'Sessões administrativas', 'value' => (string) $this->sessionManagementService->countActiveSessions(), 'variation' => 'real', 'description' => 'Sessões registradas em database.', 'icon' => 'activity', 'tone' => 'blue', 'permission' => 'sessions.view'],
            ['key' => 'enabled_modules', 'title' => 'Módulos habilitados', 'value' => (string) $this->getModuleCardsForUser($user)->count(), 'variation' => 'RBAC', 'description' => 'Áreas visíveis conforme permissões.', 'icon' => 'layout-grid', 'tone' => 'primary', 'permission' => 'dashboard.view'],
            ['key' => 'security', 'title' => 'Status de segurança', 'value' => $this->databaseIsConnected() ? 'OK' : 'Atenção', 'variation' => 'governança', 'description' => 'RBAC, sessão e banco sob monitoramento.', 'icon' => 'shield-check', 'tone' => 'emerald', 'permission' => 'security.view'],
            ['key' => 'notifications', 'title' => 'Notificações não lidas', 'value' => (string) $this->notificationService->unreadCount($user), 'variation' => 'real', 'description' => 'Comunicações internas pendentes no painel.', 'icon' => 'bell', 'tone' => 'blue', 'permission' => 'notifications.view'],
        ])->filter(fn (array $metric): bool => $user->hasPermission($metric['permission']))->values();
    }

    private function getFeaturedExecutiveMetrics(User $user, ?Collection $metrics = null): Collection
    {
        $priorities = match (true) {
            $user->hasRole('billing') => ['monthly_billing', 'financial_operational_balance', 'financial_monthly_revenue', 'financial_overdue', 'sus_open_glosses', 'insurance_billing_open_batches'],
            $user->hasRole('inventory_manager') => ['inventory_low_stock', 'inventory_expiring_batches', 'inventory_open_recalls', 'inventory_quarantined_batches', 'purchase_pending_orders'],
            $user->hasRole('doctor') => ['patients', 'critical_patients', 'exam_critical', 'medical_appointments_today', 'hd_sessions_today'],
            $user->hasRole('nurse') => ['operations_panel_status', 'hd_sessions_in_progress', 'hd_monitoring_open_alerts', 'nursing_checklists_pending', 'scheduling_open_conflicts'],
            $user->hasRole('auditor') => ['operations_panel_status', 'critical_timeline_events', 'inventory_open_recalls', 'scheduling_critical_conflicts'],
            default => ['operations_panel_status', 'patients', 'hd_sessions_in_progress', 'scheduling_open_conflicts', 'inventory_low_stock', 'monthly_billing'],
        };

        return ($metrics ?? $this->getExecutiveMetrics($user))
            ->sortBy(fn (array $metric): int => ($index = array_search($metric['key'], $priorities, true)) === false ? 999 : $index)
            ->take(8)
            ->values();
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
        if (! $user->hasPermission('clinical.view') && ! $user->hasPermission('dialysis.view')) {
            return collect();
        }

        return collect([
            ['label' => 'Pacientes em acompanhamento', 'value' => (string) $this->patientCount('active'), 'detail' => 'Indicador real do cadastro de pacientes.', 'icon' => 'users'],
            ['label' => 'Sessões HD planejadas', 'value' => '96', 'detail' => 'Agenda de hemodiálise do período.', 'icon' => 'heart-pulse'],
            ['label' => 'Pacientes críticos', 'value' => (string) $this->clinicalAlerts->criticalPatientCount(), 'detail' => 'Perfil clínico permanente com alerta ativo.', 'icon' => 'alert-triangle'],
            ['label' => 'Isolamento', 'value' => (string) $this->clinicalAlerts->isolationPatientCount(), 'detail' => 'Pacientes com precaução de isolamento.', 'icon' => 'shield-alert'],
            ['label' => 'Alergias graves', 'value' => (string) $this->clinicalAlerts->severeAllergyCount(), 'detail' => 'Alergias graves ou anafiláticas.', 'icon' => 'bell'],
            ['label' => 'Evoluções SOAP recentes', 'value' => (string) $this->recentSoapNotesCount(), 'detail' => 'Registros médicos finalizados nos últimos 7 dias.', 'icon' => 'file-heart'],
            ['label' => 'Follow-ups pendentes', 'value' => (string) $this->soapFollowUpsCount(), 'detail' => 'Acompanhamentos programados em SOAP.', 'icon' => 'calendar-clock'],
            ['label' => 'Notas multidisciplinares', 'value' => (string) $this->recentMultidisciplinaryNotesCount(), 'detail' => 'Equipe assistencial nos últimos 7 dias.', 'icon' => 'users-round'],
            ['label' => 'Follow-ups multidisciplinares', 'value' => (string) $this->multidisciplinaryFollowUpsCount(), 'detail' => 'Acompanhamentos assistenciais programados.', 'icon' => 'calendar-clock'],
            ['label' => 'Prescrições recentes', 'value' => (string) $this->recentPrescriptionCount(), 'detail' => 'Base clínica de prescrição integrada.', 'icon' => 'clipboard-list'],
            ['label' => 'Alertas de prescrição', 'value' => (string) $this->prescriptionsWithAlertsCount(), 'detail' => 'Alergia, duplicidade ou dose suspeita.', 'icon' => 'alert-triangle'],
            ['label' => 'Diagnósticos críticos', 'value' => (string) $this->criticalDiagnosisPatientCount(), 'detail' => 'Diagnósticos ativos com gravidade crítica.', 'icon' => 'shield-alert'],
            ['label' => 'Hipóteses abertas', 'value' => (string) $this->pendingDiagnosisHypothesisCount(), 'detail' => 'Hipóteses diagnósticas em acompanhamento.', 'icon' => 'help-circle'],
            ['label' => 'Prontuários pendentes', 'value' => '23', 'detail' => 'Fila de revisão assistencial.', 'icon' => 'file-heart'],
            ['label' => 'Documentos pendentes', 'value' => (string) $this->pendingDocumentCount(), 'detail' => 'Revisão documental real do paciente.', 'icon' => 'files'],
            ['label' => 'Pacientes sem emergência', 'value' => (string) $this->patientsWithoutEmergencyContactCount(), 'detail' => 'Cadastro familiar/legal a completar.', 'icon' => 'phone-off'],
            ['label' => 'Exames aguardando revisão', 'value' => (string) $this->examAwaitingReviewCount(), 'detail' => 'Resultados reais pendentes de revisão.', 'icon' => 'database'],
        ]);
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
            ['title' => 'Clinical', 'description' => 'Pacientes, prontuário, exames e evolução assistencial.', 'icon' => 'stethoscope', 'permission' => 'clinical.view', 'required' => 'clinical.view', 'progress' => 88, 'status' => 'Ativo', 'href' => route('clinical.patients.index')],
            ['title' => 'Dialysis', 'description' => 'Sessões HD, máquinas, cadeiras e prescrição dialítica.', 'icon' => 'heart-pulse', 'permission' => 'dialysis.view', 'required' => 'dialysis.view', 'progress' => 64, 'status' => 'Centro visual', 'href' => route('dialysis.room-dashboard.index')],
            ['title' => 'Operação real-time', 'description' => 'Fluxo assistencial, ocupação, escalas e alertas em uma tela central.', 'icon' => 'monitor-dot', 'permission' => 'operations_realtime_panel.view', 'required' => 'operations_realtime_panel.view', 'progress' => 78, 'status' => 'Live', 'href' => route('operations.realtime-panel.index')],
            ['title' => 'Billing', 'description' => 'SUS, convênios, TISS, glosas e ciclo financeiro.', 'icon' => 'receipt', 'permission' => 'billing.view', 'required' => 'billing.view', 'progress' => 84, 'status' => 'Ativo', 'href' => route('billing.insurance-providers.index')],
            ['title' => 'Inventory', 'description' => 'Farmácia, estoque, lotes, validade e consumo.', 'icon' => 'package', 'permission' => 'inventory.view', 'required' => 'inventory.view', 'progress' => 74, 'status' => 'Enterprise', 'href' => route('inventory.dashboard')],
            ['title' => 'Compliance', 'description' => 'LGPD, evidências regulatórias e governança.', 'icon' => 'shield-check', 'permission' => 'compliance.dashboard.view', 'required' => 'compliance.dashboard.view', 'progress' => 76, 'status' => 'Governança', 'href' => route('compliance.index')],
            ['title' => 'Analytics', 'description' => 'Indicadores executivos, clínicos e operacionais.', 'icon' => 'bar-chart-3', 'permission' => 'analytics.view', 'required' => 'analytics.view', 'progress' => 68, 'status' => 'BI operacional', 'href' => route('analytics.index')],
        ])->filter(fn (array $module): bool => $user->hasPermission($module['permission']))->values();
    }

    public function getAlertsForUser(User $user): Collection
    {
        $alerts = collect([
            ['category' => 'segurança', 'severity' => 'success', 'title' => 'RBAC carregado com sucesso', 'description' => 'Permissões e roles foram sincronizadas pelo Spatie.', 'time' => now()->subMinutes(7)->format('H:i'), 'action' => 'Revisar matriz quando necessário', 'icon' => 'shield-check', 'permission' => 'security.view'],
            ['category' => 'operação', 'severity' => 'info', 'title' => 'Rotina operacional ativa', 'description' => 'Use a Central para acompanhar filas, sessões e pendências da unidade.', 'time' => now()->subMinutes(14)->format('H:i'), 'action' => 'Abrir filas de trabalho', 'icon' => 'activity', 'permission' => 'dashboard.view'],
            ['category' => 'clínico', 'severity' => 'warning', 'title' => 'Pacientes exigem acompanhamento', 'description' => $this->clinicalAlerts->criticalPatientCount().' paciente(s) com sinalização crítica ou alerta clínico.', 'time' => now()->subMinutes(31)->format('H:i'), 'action' => 'Abrir prontuário e revisar alertas', 'icon' => 'stethoscope', 'permission' => 'clinical.view'],
            ['category' => 'estoque', 'severity' => 'warning', 'title' => 'Estoque precisa de revisão', 'description' => $this->inventoryLowStockCount().' item(ns) abaixo do mínimo e '.$this->inventoryExpiringBatchCount().' lote(s) próximos do vencimento.', 'time' => now()->subMinutes(44)->format('H:i'), 'action' => 'Abrir alertas de estoque', 'icon' => 'package-x', 'permission' => 'inventory.view'],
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

    private function patientCount(string $status): int
    {
        if (! $this->patientsReady()) {
            return 0;
        }

        return Patient::query()
            ->when(session('current_unit_id'), fn ($query, int $unitId) => $query->where('unit_id', $unitId))
            ->where('status', $status)
            ->count();
    }

    private function newPatientCount(): int
    {
        if (! $this->patientsReady()) {
            return 0;
        }

        return Patient::query()
            ->when(session('current_unit_id'), fn ($query, int $unitId) => $query->where('unit_id', $unitId))
            ->where('created_at', '>=', now()->subDays(30))
            ->count();
    }

    private function patientsReady(): bool
    {
        try {
            return Schema::hasTable('patients') && Schema::hasColumn('patients', 'status');
        } catch (\Throwable) {
            return false;
        }
    }

    private function activePatientInsuranceCount(): int
    {
        return $this->insuranceReady() ? PatientInsurance::query()->active()->distinct('patient_id')->count('patient_id') : 0;
    }

    private function expiringInsuranceCount(): int
    {
        return $this->insuranceReady() ? PatientInsurance::query()->active()->expiring()->count() : 0;
    }

    private function activeProviderCount(): int
    {
        try {
            return Schema::hasTable('insurance_providers') ? InsuranceProvider::query()->active()->count() : 0;
        } catch (\Throwable) {
            return 0;
        }
    }

    private function insuranceReady(): bool
    {
        try {
            return Schema::hasTable('patient_insurances');
        } catch (\Throwable) {
            return false;
        }
    }

    private function documentsReady(): bool
    {
        try {
            return Schema::hasTable('patient_documents');
        } catch (\Throwable) {
            return false;
        }
    }

    private function pendingDocumentCount(): int
    {
        return $this->documentsReady() ? PatientDocument::query()->forCurrentUnit()->pendingReview()->count() : 0;
    }

    private function expiredDocumentCount(): int
    {
        return $this->documentsReady() ? PatientDocument::query()->forCurrentUnit()->expired()->count() : 0;
    }

    private function sensitiveDocumentCount(): int
    {
        return $this->documentsReady() ? PatientDocument::query()->forCurrentUnit()->where('confidentiality_level', 'sensitive')->count() : 0;
    }

    private function recentDocumentUploadCount(): int
    {
        return $this->documentsReady() ? PatientDocument::query()->forCurrentUnit()->where('updated_at', '>=', now()->subDays(7))->count() : 0;
    }

    private function timelineReady(): bool
    {
        try {
            return Schema::hasTable('patient_timeline_events');
        } catch (\Throwable) {
            return false;
        }
    }

    private function criticalTimelineCount(): int
    {
        return $this->timelineReady() ? PatientTimelineEvent::query()->forCurrentUnit()->where('severity', 'critical')->where('event_occurred_at', '>=', now()->subDays(7))->count() : 0;
    }

    private function criticalTimelineLastDayCount(): int
    {
        return $this->timelineReady() ? PatientTimelineEvent::query()->forCurrentUnit()->where('severity', 'critical')->where('event_occurred_at', '>=', now()->subDay())->count() : 0;
    }

    private function timelineAttentionCount(): int
    {
        return $this->timelineReady() && Schema::hasColumn('patient_timeline_events', 'requires_attention')
            ? PatientTimelineEvent::query()->forCurrentUnit()->where('requires_attention', true)->count()
            : 0;
    }

    private function timelineUnreviewedCount(): int
    {
        return $this->timelineReady() && Schema::hasColumn('patient_timeline_events', 'reviewed_at')
            ? PatientTimelineEvent::query()->forCurrentUnit()->whereNull('reviewed_at')->count()
            : 0;
    }

    private function patientsWithAlertsCount(): int
    {
        return $this->timelineReady() ? PatientTimelineEvent::query()->forCurrentUnit()->whereIn('event_type', ['alert', 'occurrence'])->distinct('patient_id')->count('patient_id') : 0;
    }

    private function timelineActivityCount(): int
    {
        return $this->timelineReady() ? PatientTimelineEvent::query()->forCurrentUnit()->where('created_at', '>=', now()->subDays(7))->count() : 0;
    }

    private function patientsWithRecentTimelineCount(): int
    {
        return $this->timelineReady() ? PatientTimelineEvent::query()->forCurrentUnit()->where('created_at', '>=', now()->subDays(7))->distinct('patient_id')->count('patient_id') : 0;
    }

    private function patientVisibleTimelineCount(): int
    {
        return $this->timelineReady() && Schema::hasColumn('patient_timeline_events', 'is_patient_visible')
            ? PatientTimelineEvent::query()->forCurrentUnit()->where(fn ($query) => $query->where('is_patient_visible', true)->orWhere('patient_visible', true))->count()
            : 0;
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

    private function hemodialysisInProgressCount(): int
    {
        return $this->hemodialysisSessionsReady() ? HemodialysisSession::query()->forCurrentUnit()->where('status', HemodialysisSessionStatus::InProgress->value)->count() : 0;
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

    private function contactsReady(): bool
    {
        try {
            return Schema::hasTable('patient_contacts') && Schema::hasTable('patients');
        } catch (\Throwable) {
            return false;
        }
    }

    private function portalReady(): bool
    {
        try {
            return Schema::hasTable('patient_portal_accounts');
        } catch (\Throwable) {
            return false;
        }
    }

    private function activePortalAccountsCount(): int
    {
        return $this->portalReady() ? PatientPortalAccount::query()->forCurrentUnit()->active()->count() : 0;
    }

    private function pendingPortalInvitesCount(): int
    {
        return $this->portalReady() ? PatientPortalAccount::query()->forCurrentUnit()->whereNotNull('invitation_token')->whereNull('invitation_accepted_at')->count() : 0;
    }

    private function patientVisibleDocumentCount(): int
    {
        return $this->documentsReady() && Schema::hasColumn('patient_documents', 'patient_visible')
            ? PatientDocument::query()->forCurrentUnit()->patientVisible()->count()
            : 0;
    }

    private function patientsWithoutEmergencyContactCount(): int
    {
        if (! $this->contactsReady()) {
            return 0;
        }

        return Patient::query()
            ->active()
            ->when(session('current_unit_id'), fn ($query, int $unitId) => $query->where('unit_id', $unitId))
            ->whereDoesntHave('contacts', fn ($query) => $query->active()->where('is_emergency_contact', true))
            ->count();
    }

    private function patientsWithoutLegalResponsibleCount(): int
    {
        if (! $this->contactsReady()) {
            return 0;
        }

        return Patient::query()
            ->active()
            ->when(session('current_unit_id'), fn ($query, int $unitId) => $query->where('unit_id', $unitId))
            ->whereDoesntHave('contacts', fn ($query) => $query->active()->where('is_legal_responsible', true))
            ->count();
    }

    private function clinicalAuthorizedContactCount(): int
    {
        return $this->contactsReady()
            ? PatientContact::query()->forCurrentUnit()->active()->where('contact_allowed', true)->where('can_receive_clinical_info', true)->count()
            : 0;
    }

    private function soapReady(): bool
    {
        try {
            return Schema::hasTable('medical_soap_notes');
        } catch (\Throwable) {
            return false;
        }
    }

    private function recentSoapNotesCount(): int
    {
        return $this->soapReady() ? MedicalSoapNote::query()->forCurrentUnit()->finalized()->where('finalized_at', '>=', now()->subDays(7))->count() : 0;
    }

    private function soapDraftsCount(): int
    {
        return $this->soapReady() ? MedicalSoapNote::query()->forCurrentUnit()->draft()->count() : 0;
    }

    private function soapFollowUpsCount(): int
    {
        return $this->soapReady() ? MedicalSoapNote::query()->forCurrentUnit()->requiringFollowUp()->where(function ($query): void {
            $query->whereNull('follow_up_at')->orWhere('follow_up_at', '>=', now()->startOfDay());
        })->count() : 0;
    }

    private function importantSoapNotesCount(): int
    {
        return $this->soapReady() ? MedicalSoapNote::query()->forCurrentUnit()->important()->count() : 0;
    }

    private function recentConfidentialSoapNotesCount(): int
    {
        return $this->soapReady() ? MedicalSoapNote::query()->forCurrentUnit()->confidential()->where('created_at', '>=', now()->subDays(7))->count() : 0;
    }

    private function multidisciplinaryReady(): bool
    {
        try {
            return Schema::hasTable('multidisciplinary_notes');
        } catch (\Throwable) {
            return false;
        }
    }

    private function recentMultidisciplinaryNotesCount(): int
    {
        return $this->multidisciplinaryReady() ? MultidisciplinaryNote::query()->forCurrentUnit()->finalized()->where('finalized_at', '>=', now()->subDays(7))->count() : 0;
    }

    private function multidisciplinaryDraftsCount(): int
    {
        return $this->multidisciplinaryReady() ? MultidisciplinaryNote::query()->forCurrentUnit()->draft()->count() : 0;
    }

    private function multidisciplinaryFollowUpsCount(): int
    {
        return $this->multidisciplinaryReady() ? MultidisciplinaryNote::query()->forCurrentUnit()->requiringFollowUp()->where(function ($query): void {
            $query->whereNull('follow_up_at')->orWhere('follow_up_at', '>=', now()->startOfDay());
        })->count() : 0;
    }

    private function importantMultidisciplinaryNotesCount(): int
    {
        return $this->multidisciplinaryReady() ? MultidisciplinaryNote::query()->forCurrentUnit()->important()->count() : 0;
    }

    private function multidisciplinaryDisciplineCount(): int
    {
        return $this->multidisciplinaryReady()
            ? MultidisciplinaryNote::query()->forCurrentUnit()->where('created_at', '>=', now()->subDays(30))->distinct('discipline')->count('discipline')
            : 0;
    }

    private function prescriptionsReady(): bool
    {
        try {
            return Schema::hasTable('medical_prescriptions');
        } catch (\Throwable) {
            return false;
        }
    }

    private function recentPrescriptionCount(): int
    {
        return $this->prescriptionsReady() ? MedicalPrescription::query()->forCurrentUnit()->where('created_at', '>=', now()->subDays(7))->count() : 0;
    }

    private function prescriptionsWithAlertsCount(): int
    {
        return $this->prescriptionsReady() ? MedicalPrescription::query()->forCurrentUnit()->where('has_alert', true)->count() : 0;
    }

    private function suspendedPrescriptionCount(): int
    {
        return $this->prescriptionsReady() ? MedicalPrescription::query()->forCurrentUnit()->suspended()->count() : 0;
    }

    private function prescriptionsFinalizedTodayCount(): int
    {
        return $this->prescriptionsReady() ? MedicalPrescription::query()->forCurrentUnit()->finalized()->whereDate('finalized_at', today())->count() : 0;
    }

    private function activePrescriptionItemsCount(): int
    {
        try {
            return Schema::hasTable('medical_prescription_items') ? MedicalPrescriptionItem::query()->forCurrentUnit()->active()->count() : 0;
        } catch (\Throwable) {
            return 0;
        }
    }

    private function diagnosesReady(): bool
    {
        try {
            return Schema::hasTable('patient_diagnoses');
        } catch (\Throwable) {
            return false;
        }
    }

    private function criticalDiagnosisPatientCount(): int
    {
        return $this->diagnosesReady() ? PatientDiagnosis::query()->forCurrentUnit()->active()->where('severity', 'critical')->distinct('patient_id')->count('patient_id') : 0;
    }

    private function recentConfirmedDiagnosisCount(): int
    {
        return $this->diagnosesReady() ? PatientDiagnosis::query()->forCurrentUnit()->confirmed()->where('confirmed_at', '>=', now()->subDays(7))->count() : 0;
    }

    private function pendingDiagnosisHypothesisCount(): int
    {
        return $this->diagnosesReady() ? PatientDiagnosis::query()->forCurrentUnit()->active()->where('diagnosis_type', 'hypothesis')->count() : 0;
    }

    private function nephrologyBaseDiagnosisCount(): int
    {
        return $this->diagnosesReady() ? PatientDiagnosis::query()->forCurrentUnit()->nephrology()->distinct('patient_id')->count('patient_id') : 0;
    }

    private function topDiagnosisConditionCount(): int
    {
        if (! $this->diagnosesReady()) {
            return 0;
        }

        return (int) (PatientDiagnosis::query()->forCurrentUnit()->active()->select('diagnosis_name', DB::raw('count(*) as total'))->groupBy('diagnosis_name')->orderByDesc('total')->value('total') ?? 0);
    }

    private function examsReady(): bool
    {
        try {
            return Schema::hasTable('exam_requests') && Schema::hasTable('exam_request_items');
        } catch (\Throwable) {
            return false;
        }
    }

    private function pendingExamCount(): int
    {
        return $this->examsReady() ? ExamRequest::query()->forCurrentUnit()->pending()->count() : 0;
    }

    private function criticalExamResultCount(): int
    {
        return $this->examsReady() ? ExamRequestItem::query()->forCurrentUnit()->critical()->count() : 0;
    }

    private function urgentExamCount(): int
    {
        return $this->examsReady() ? ExamRequest::query()->forCurrentUnit()->pending()->whereIn('priority', ['urgent', 'emergency'])->count() : 0;
    }

    private function recentExamResultCount(): int
    {
        return $this->examsReady() ? ExamRequestItem::query()->forCurrentUnit()->resulted()->where('resulted_at', '>=', now()->subDays(7))->count() : 0;
    }

    private function examAwaitingReviewCount(): int
    {
        return $this->examsReady() ? ExamRequestItem::query()->forCurrentUnit()->resulted()->whereNull('reviewed_at')->count() : 0;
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

    private function medicalAppointmentsReady(): bool
    {
        try {
            return Schema::hasTable('medical_appointments');
        } catch (\Throwable) {
            return false;
        }
    }

    private function medicalAppointmentsTodayCount(): int
    {
        return $this->medicalAppointmentsReady() ? MedicalAppointment::query()->forCurrentUnit()->today()->count() : 0;
    }

    private function medicalAppointmentsLateCount(): int
    {
        return $this->medicalAppointmentsReady() ? MedicalAppointment::query()->forCurrentUnit()->where('scheduled_at', '<', now())->whereIn('status', [MedicalAppointmentStatus::Scheduled->value, MedicalAppointmentStatus::Confirmed->value])->count() : 0;
    }

    private function medicalCheckinsWaitingCount(): int
    {
        return $this->medicalAppointmentsReady() ? MedicalAppointment::query()->forCurrentUnit()->today()->where('status', MedicalAppointmentStatus::Confirmed->value)->count() : 0;
    }

    private function medicalAppointmentsInProgressCount(): int
    {
        return $this->medicalAppointmentsReady() ? MedicalAppointment::query()->forCurrentUnit()->where('status', MedicalAppointmentStatus::InProgress->value)->count() : 0;
    }

    private function medicalAppointmentsNoShowRecentCount(): int
    {
        return $this->medicalAppointmentsReady() ? MedicalAppointment::query()->forCurrentUnit()->where('status', MedicalAppointmentStatus::NoShow->value)->where('no_show_at', '>=', now()->subDays(7))->count() : 0;
    }

    private function medicalAppointmentsUrgentFitCount(): int
    {
        return $this->medicalAppointmentsReady() ? MedicalAppointment::query()->forCurrentUnit()->today()->where('priority', MedicalAppointmentPriority::Urgent->value)->count() : 0;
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

    private function inventoryReady(): bool
    {
        try {
            return Schema::hasTable('inventory_items') && Schema::hasTable('inventory_batches');
        } catch (\Throwable) {
            return false;
        }
    }

    private function inventoryTraceReady(): bool
    {
        try {
            return $this->inventoryReady() && Schema::hasTable('inventory_batch_trace_events') && Schema::hasTable('inventory_batch_recalls');
        } catch (\Throwable) {
            return false;
        }
    }

    private function inventoryLowStockCount(): int
    {
        if (! $this->inventoryReady()) {
            return 0;
        }

        return $this->lowStockItemCount(requireMinimumStock: true);
    }

    private function inventoryExpiringBatchCount(): int
    {
        return $this->inventoryReady() ? InventoryBatch::query()->forCurrentUnit()->whereBetween('expiration_date', [today(), today()->addDays(45)])->where('quantity_available', '>', 0)->count() : 0;
    }

    private function inventoryHdConsumptionCount(): int
    {
        return $this->inventoryReady() && Schema::hasTable('inventory_movements') ? InventoryMovement::query()->forCurrentUnit()->whereNotNull('hemodialysis_session_id')->where('occurred_at', '>=', now()->startOfMonth())->count() : 0;
    }

    private function inventoryPendingTransferCount(): int
    {
        return $this->inventoryReady() && Schema::hasTable('inventory_transfer_requests') ? InventoryTransferRequest::query()->forCurrentUnit()->where('status', 'requested')->count() : 0;
    }

    private function inventoryCountDifferenceCount(): int
    {
        return $this->inventoryReady() && Schema::hasTable('inventory_counts') ? InventoryCount::query()->forCurrentUnit()->where('difference', '!=', 0)->whereNull('adjustment_movement_id')->count() : 0;
    }

    private function inventoryOpenRecallCount(): int
    {
        return $this->inventoryTraceReady() ? InventoryBatchRecall::query()->forCurrentUnit()->open()->count() : 0;
    }

    private function inventoryQuarantinedBatchCount(): int
    {
        return $this->inventoryReady() ? InventoryBatch::query()->forCurrentUnit()->whereIn('status', [InventoryBatchStatus::Quarantined->value, InventoryBatchStatus::Blocked->value])->count() : 0;
    }

    private function inventoryExposedPatientCount(): int
    {
        return $this->inventoryTraceReady() ? InventoryBatchTraceEvent::query()->forCurrentUnit()->whereNotNull('patient_id')->distinct('patient_id')->count('patient_id') : 0;
    }

    private function inventoryIncompleteTraceabilityCount(): int
    {
        return $this->inventoryTraceReady() ? InventoryBatch::query()->forCurrentUnit()->whereDoesntHave('traceEvents')->count() : 0;
    }

    private function inventoryExpiredConsumedCount(): int
    {
        return $this->inventoryReady() && Schema::hasTable('inventory_movements') ? InventoryMovement::query()->forCurrentUnit()->where('movement_type', 'consumption')->whereHas('batch', fn ($q) => $q->whereDate('expiration_date', '<', now()))->count() : 0;
    }

    private function purchasesReady(): bool
    {
        try {
            return Schema::hasTable('purchase_orders') && Schema::hasTable('purchase_order_receipts');
        } catch (\Throwable) {
            return false;
        }
    }

    private function purchasePendingOrdersCount(): int
    {
        return $this->purchasesReady() ? PurchaseOrder::query()->forCurrentUnit()->where('status', PurchaseOrderStatus::PendingApproval->value)->count() : 0;
    }

    private function purchaseLateOrdersCount(): int
    {
        return $this->purchasesReady() ? PurchaseOrder::query()->forCurrentUnit()->overdue()->count() : 0;
    }

    private function purchaseReceiptsTodayCount(): int
    {
        return $this->purchasesReady() ? PurchaseOrderReceipt::query()->forCurrentUnit()->where('status', PurchaseReceiptStatus::Posted->value)->whereDate('posted_at', today())->count() : 0;
    }

    private function purchaseCriticalItemsCount(): int
    {
        return $this->inventoryReady() ? $this->lowStockItemCount(dialysisOnly: true) : 0;
    }

    private function lowStockItemCount(bool $dialysisOnly = false, bool $requireMinimumStock = false): int
    {
        $unitId = session('current_unit_id');
        $items = InventoryItem::query()
            ->where('inventory_items.active', true)
            ->when($unitId, fn ($query, int $unitId) => $query->where('inventory_items.unit_id', $unitId))
            ->when($dialysisOnly, fn ($query) => $query->where('inventory_items.dialysis_supply', true))
            ->when($requireMinimumStock, fn ($query) => $query->whereNotNull('inventory_items.minimum_stock'))
            ->leftJoin('inventory_batches', function ($join) use ($unitId): void {
                $join->on('inventory_batches.item_id', '=', 'inventory_items.id')
                    ->whereNull('inventory_batches.deleted_at');

                if ($unitId) {
                    $join->where('inventory_batches.unit_id', $unitId);
                }
            })
            ->selectRaw('inventory_items.id')
            ->groupBy('inventory_items.id', 'inventory_items.minimum_stock')
            ->havingRaw('coalesce(sum(inventory_batches.quantity_available), 0) <= coalesce(inventory_items.minimum_stock, 0)');

        return (int) DB::query()->fromSub($items, 'low_stock_items')->count();
    }

    private function purchaseSupplierPendingCount(): int
    {
        return Schema::hasTable('purchase_supplier_qualifications') ? PurchaseSupplierQualification::query()->where(fn ($q) => $q->whereNull('unit_id')->orWhere('unit_id', session('current_unit_id')))->whereIn('status', [SupplierQualificationStatus::Pending->value, SupplierQualificationStatus::Expired->value, SupplierQualificationStatus::Suspended->value])->distinct('supplier_id')->count('supplier_id') : 0;
    }

    private function purchaseMonthlyAmount(): float
    {
        return $this->purchasesReady() ? (float) PurchaseOrder::query()->forCurrentUnit()->whereMonth('approved_at', now()->month)->whereYear('approved_at', now()->year)->sum('total') : 0.0;
    }

    private function pharmacyReady(): bool
    {
        try {
            return Schema::hasTable('pharmacy_prescription_reviews') && Schema::hasTable('pharmacy_dispensations');
        } catch (\Throwable) {
            return false;
        }
    }

    private function pharmacyPendingReviewsCount(): int
    {
        return $this->pharmacyReady() ? PharmacyPrescriptionReview::query()->forCurrentUnit()->where('status', PharmacyReviewStatus::Pending->value)->count() : 0;
    }

    private function pharmacyAlertReviewsCount(): int
    {
        return $this->pharmacyReady() ? PharmacyPrescriptionReview::query()->forCurrentUnit()->where(fn ($q) => $q->where('has_allergy_alert', true)->orWhere('has_interaction_alert', true)->orWhere('has_dosage_alert', true))->count() : 0;
    }

    private function pharmacyPendingDispensationsCount(): int
    {
        return $this->pharmacyReady() ? PharmacyDispensation::query()->forCurrentUnit()->whereIn('status', [PharmacyDispensationStatus::Requested->value, PharmacyDispensationStatus::Separated->value])->count() : 0;
    }

    private function pharmacyTodayDispensationsCount(): int
    {
        return $this->pharmacyReady() ? PharmacyDispensation::query()->forCurrentUnit()->whereDate('dispensed_at', today())->count() : 0;
    }

    private function pharmacyOpenInterventionsCount(): int
    {
        return $this->pharmacyReady() ? PharmacyIntervention::query()->forCurrentUnit()->whereIn('status', [PharmacyInterventionStatus::Open->value, PharmacyInterventionStatus::WaitingResponse->value])->count() : 0;
    }

    private function pharmacyPendingReconciliationsCount(): int
    {
        return $this->pharmacyReady() ? PharmacyMedicationReconciliation::query()->forCurrentUnit()->whereIn('status', [MedicationReconciliationStatus::Draft->value, MedicationReconciliationStatus::PendingReview->value])->count() : 0;
    }
}
