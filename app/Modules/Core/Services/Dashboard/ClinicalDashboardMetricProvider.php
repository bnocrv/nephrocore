<?php

namespace App\Modules\Core\Services\Dashboard;

use App\Models\User;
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
use App\Modules\MedicalAppointments\Enums\MedicalAppointmentPriority;
use App\Modules\MedicalAppointments\Enums\MedicalAppointmentStatus;
use App\Modules\MedicalAppointments\Models\MedicalAppointment;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ClinicalDashboardMetricProvider
{
    public function __construct(
        private readonly ClinicalAlertService $clinicalAlerts,
    ) {}

    public function metrics(): array
    {
        return [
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
            ['key' => 'medical_appointments_today', 'title' => 'Consultas hoje', 'value' => (string) $this->medicalAppointmentsTodayCount(), 'variation' => 'hoje', 'description' => 'Consultas médicas agendadas para hoje.', 'icon' => 'calendar-days', 'tone' => 'blue', 'permission' => 'medical_appointments.view'],
            ['key' => 'medical_appointments_late', 'title' => 'Consultas em atraso', 'value' => (string) $this->medicalAppointmentsLateCount(), 'variation' => 'real', 'description' => 'Consultas confirmadas ou agendadas com horário vencido.', 'icon' => 'clock', 'tone' => 'amber', 'permission' => 'medical_appointments.view'],
            ['key' => 'medical_checkins_waiting', 'title' => 'Check-ins aguardando', 'value' => (string) $this->medicalCheckinsWaitingCount(), 'variation' => 'hoje', 'description' => 'Pacientes confirmados aguardando chegada.', 'icon' => 'user-check', 'tone' => 'amber', 'permission' => 'medical_appointments.check_in'],
            ['key' => 'medical_in_progress', 'title' => 'Atendimentos em andamento', 'value' => (string) $this->medicalAppointmentsInProgressCount(), 'variation' => 'real', 'description' => 'Consultas médicas em atendimento.', 'icon' => 'stethoscope', 'tone' => 'emerald', 'permission' => 'medical_appointments.view'],
            ['key' => 'medical_no_show_recent', 'title' => 'Faltas recentes', 'value' => (string) $this->medicalAppointmentsNoShowRecentCount(), 'variation' => '7 dias', 'description' => 'Ausências registradas recentemente.', 'icon' => 'calendar-x', 'tone' => 'red', 'permission' => 'medical_appointments.view'],
            ['key' => 'medical_urgent_fits', 'title' => 'Encaixes urgentes', 'value' => (string) $this->medicalAppointmentsUrgentFitCount(), 'variation' => 'hoje', 'description' => 'Consultas urgentes/encaixes no dia.', 'icon' => 'alert-triangle', 'tone' => 'red', 'permission' => 'medical_appointments.view'],
            ['key' => 'patients_without_emergency_contact', 'title' => 'Sem contato de emergência', 'value' => (string) $this->patientsWithoutEmergencyContactCount(), 'variation' => 'real', 'description' => 'Pacientes ativos sem contato emergencial estruturado.', 'icon' => 'phone-off', 'tone' => 'amber', 'permission' => 'patient_contacts.view'],
            ['key' => 'patients_without_legal_responsible', 'title' => 'Sem responsável legal', 'value' => (string) $this->patientsWithoutLegalResponsibleCount(), 'variation' => 'real', 'description' => 'Pacientes ativos sem responsável legal vinculado.', 'icon' => 'shield-alert', 'tone' => 'slate', 'permission' => 'patient_contacts.view'],
            ['key' => 'clinical_authorized_contacts', 'title' => 'Contatos autorizados', 'value' => (string) $this->clinicalAuthorizedContactCount(), 'variation' => 'LGPD', 'description' => 'Contatos ativos autorizados a receber informação clínica.', 'icon' => 'badge-check', 'tone' => 'emerald', 'permission' => 'patient_contacts.view'],
            ['key' => 'clinical_alerts', 'title' => 'Alertas clínicos', 'value' => (string) $this->clinicalAlerts->criticalPatientCount(), 'variation' => 'real', 'description' => 'Alertas críticos estruturados no perfil clínico.', 'icon' => 'alert-triangle', 'tone' => 'amber', 'permission' => 'clinical_alerts.view'],
        ];
    }

    public function snapshotFor(User $user): Collection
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

    private function patientVisibleDocumentCount(): int
    {
        return $this->documentsReady() && Schema::hasColumn('patient_documents', 'patient_visible')
            ? PatientDocument::query()->forCurrentUnit()->patientVisible()->count()
            : 0;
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

    private function contactsReady(): bool
    {
        try {
            return Schema::hasTable('patient_contacts') && Schema::hasTable('patients');
        } catch (\Throwable) {
            return false;
        }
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
}
