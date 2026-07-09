<?php

namespace App\Shared\Support;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;

class RbacMatrix
{
    public static function permissions(): array
    {
        return [
            ['name' => 'dashboard.view', 'label' => 'Dashboard: visualizar', 'module' => 'dashboard', 'action' => 'view', 'description' => 'Acessar o painel executivo do NephroCore.'],
            ['name' => 'users.view', 'label' => 'Usuarios: visualizar', 'module' => 'users', 'action' => 'view', 'description' => 'Listar usuarios, perfis e status de acesso.'],
            ['name' => 'users.create', 'label' => 'Usuarios: criar', 'module' => 'users', 'action' => 'create', 'description' => 'Criar contas operacionais e administrativas.'],
            ['name' => 'users.update', 'label' => 'Usuarios: atualizar', 'module' => 'users', 'action' => 'update', 'description' => 'Editar dados cadastrais, roles e status de usuarios.'],
            ['name' => 'users.delete', 'label' => 'Usuarios: excluir', 'module' => 'users', 'action' => 'delete', 'description' => 'Remover usuarios quando a politica operacional permitir.'],
            ['name' => 'users.activate', 'label' => 'Usuarios: ativar', 'module' => 'users', 'action' => 'activate', 'description' => 'Reativar contas administrativas e operacionais.'],
            ['name' => 'users.deactivate', 'label' => 'Usuarios: desativar', 'module' => 'users', 'action' => 'deactivate', 'description' => 'Desativar contas e invalidar sessoes ativas.'],
            ['name' => 'users.force_logout', 'label' => 'Usuarios: forcar logout', 'module' => 'users', 'action' => 'force_logout', 'description' => 'Encerrar sessoes ativas de outro usuario.'],
            ['name' => 'users.reset_password', 'label' => 'Usuarios: redefinir senha', 'module' => 'users', 'action' => 'reset_password', 'description' => 'Gerar senha temporaria e exigir troca segura.'],
            ['name' => 'healthcare_professionals.view', 'label' => 'Profissionais: visualizar', 'module' => 'healthcare_professionals', 'action' => 'view', 'description' => 'Consultar profissionais, vínculos, conselhos e equipes.'],
            ['name' => 'healthcare_professionals.create', 'label' => 'Profissionais: criar', 'module' => 'healthcare_professionals', 'action' => 'create', 'description' => 'Cadastrar profissionais de saúde.'],
            ['name' => 'healthcare_professionals.update', 'label' => 'Profissionais: atualizar', 'module' => 'healthcare_professionals', 'action' => 'update', 'description' => 'Atualizar dados e status profissionais.'],
            ['name' => 'healthcare_professionals.deactivate', 'label' => 'Profissionais: desativar', 'module' => 'healthcare_professionals', 'action' => 'deactivate', 'description' => 'Desativar profissionais com rastreabilidade.'],
            ['name' => 'healthcare_professionals.manage_assignments', 'label' => 'Profissionais: vínculos', 'module' => 'healthcare_professionals', 'action' => 'manage_assignments', 'description' => 'Gerenciar vínculos profissionais por unidade.'],
            ['name' => 'healthcare_professionals.manage_specialties', 'label' => 'Profissionais: especialidades', 'module' => 'healthcare_professionals', 'action' => 'manage_specialties', 'description' => 'Gerenciar especialidades profissionais.'],
            ['name' => 'healthcare_professionals.manage_teams', 'label' => 'Profissionais: equipes', 'module' => 'healthcare_professionals', 'action' => 'manage_teams', 'description' => 'Montar equipes multidisciplinares.'],
            ['name' => 'professional_rosters.view', 'label' => 'Escalas: visualizar', 'module' => 'professional_rosters', 'action' => 'view', 'description' => 'Visualizar escalas e plantões profissionais.'],
            ['name' => 'professional_rosters.create', 'label' => 'Escalas: criar', 'module' => 'professional_rosters', 'action' => 'create', 'description' => 'Criar escalas profissionais.'],
            ['name' => 'professional_rosters.update', 'label' => 'Escalas: atualizar', 'module' => 'professional_rosters', 'action' => 'update', 'description' => 'Atualizar escalas profissionais.'],
            ['name' => 'professional_rosters.approve', 'label' => 'Escalas: aprovar', 'module' => 'professional_rosters', 'action' => 'approve', 'description' => 'Aprovar escalas profissionais.'],
            ['name' => 'professional_rosters.publish', 'label' => 'Escalas: publicar', 'module' => 'professional_rosters', 'action' => 'publish', 'description' => 'Publicar escalas profissionais.'],
            ['name' => 'professional_rosters.archive', 'label' => 'Escalas: arquivar', 'module' => 'professional_rosters', 'action' => 'archive', 'description' => 'Arquivar escalas encerradas.'],
            ['name' => 'professional_roster_shifts.manage', 'label' => 'Plantões: gerenciar', 'module' => 'professional_rosters', 'action' => 'manage_shifts', 'description' => 'Gerenciar plantões da escala.'],
            ['name' => 'professional_shift_types.view', 'label' => 'Tipos de plantão: visualizar', 'module' => 'professional_rosters', 'action' => 'view_shift_types', 'description' => 'Consultar tipos de plantão.'],
            ['name' => 'professional_shift_types.manage', 'label' => 'Tipos de plantão: gerenciar', 'module' => 'professional_rosters', 'action' => 'manage_shift_types', 'description' => 'Gerenciar tipos de plantão.'],
            ['name' => 'professional_shift_swaps.view', 'label' => 'Trocas de plantão: visualizar', 'module' => 'professional_rosters', 'action' => 'view_swaps', 'description' => 'Consultar trocas de plantão.'],
            ['name' => 'professional_shift_swaps.request', 'label' => 'Trocas de plantão: solicitar', 'module' => 'professional_rosters', 'action' => 'request_swap', 'description' => 'Solicitar troca de plantão.'],
            ['name' => 'professional_shift_swaps.approve', 'label' => 'Trocas de plantão: aprovar', 'module' => 'professional_rosters', 'action' => 'approve_swap', 'description' => 'Aprovar trocas de plantão.'],
            ['name' => 'professional_shift_swaps.reject', 'label' => 'Trocas de plantão: rejeitar', 'module' => 'professional_rosters', 'action' => 'reject_swap', 'description' => 'Rejeitar trocas de plantão.'],
            ['name' => 'professional_shift_attendance.view', 'label' => 'Frequência: visualizar', 'module' => 'professional_rosters', 'action' => 'view_attendance', 'description' => 'Consultar frequência de plantões.'],
            ['name' => 'professional_shift_attendance.manage', 'label' => 'Frequência: gerenciar', 'module' => 'professional_rosters', 'action' => 'manage_attendance', 'description' => 'Registrar presença, saída e faltas.'],
            ['name' => 'professional_workload.view', 'label' => 'Carga horária: visualizar', 'module' => 'professional_rosters', 'action' => 'view_workload', 'description' => 'Consultar carga horária profissional.'],
            ['name' => 'organizations.view', 'label' => 'Organizações: visualizar', 'module' => 'organizations', 'action' => 'view', 'description' => 'Consultar organizações e grupos empresariais.'],
            ['name' => 'organizations.create', 'label' => 'Organizações: criar', 'module' => 'organizations', 'action' => 'create', 'description' => 'Criar organizações mantenedoras.'],
            ['name' => 'organizations.update', 'label' => 'Organizações: atualizar', 'module' => 'organizations', 'action' => 'update', 'description' => 'Atualizar organizações mantenedoras.'],
            ['name' => 'organizations.delete', 'label' => 'Organizações: excluir', 'module' => 'organizations', 'action' => 'delete', 'description' => 'Excluir organizações quando permitido.'],
            ['name' => 'clinics.view', 'label' => 'Clínicas: visualizar', 'module' => 'clinics', 'action' => 'view', 'description' => 'Consultar clínicas vinculadas.'],
            ['name' => 'clinics.create', 'label' => 'Clínicas: criar', 'module' => 'clinics', 'action' => 'create', 'description' => 'Criar clínicas vinculadas à organização.'],
            ['name' => 'clinics.update', 'label' => 'Clínicas: atualizar', 'module' => 'clinics', 'action' => 'update', 'description' => 'Atualizar clínicas.'],
            ['name' => 'clinics.delete', 'label' => 'Clínicas: excluir', 'module' => 'clinics', 'action' => 'delete', 'description' => 'Excluir clínicas quando permitido.'],
            ['name' => 'units.view', 'label' => 'Unidades: visualizar', 'module' => 'units', 'action' => 'view', 'description' => 'Consultar unidades operacionais.'],
            ['name' => 'units.create', 'label' => 'Unidades: criar', 'module' => 'units', 'action' => 'create', 'description' => 'Criar unidades operacionais.'],
            ['name' => 'units.update', 'label' => 'Unidades: atualizar', 'module' => 'units', 'action' => 'update', 'description' => 'Atualizar unidades operacionais.'],
            ['name' => 'units.delete', 'label' => 'Unidades: excluir', 'module' => 'units', 'action' => 'delete', 'description' => 'Excluir unidades quando permitido.'],
            ['name' => 'units.switch', 'label' => 'Unidades: trocar contexto', 'module' => 'units', 'action' => 'switch', 'description' => 'Trocar unidade ativa da sessão.'],
            ['name' => 'units.assign_users', 'label' => 'Unidades: vincular usuários', 'module' => 'units', 'action' => 'assign_users', 'description' => 'Vincular usuários às unidades.'],
            ['name' => 'base_registries.view', 'label' => 'Cadastros base: visualizar', 'module' => 'base_registries', 'action' => 'view', 'description' => 'Acessar cadastros administrativos base usados pelos módulos assistenciais e operacionais.'],
            ['name' => 'base_registries.manage', 'label' => 'Cadastros base: gerenciar', 'module' => 'base_registries', 'action' => 'manage', 'description' => 'Criar, atualizar e remover cadastros administrativos base.'],
            ['name' => 'patients.view', 'label' => 'Pacientes: visualizar', 'module' => 'patients', 'action' => 'view', 'description' => 'Consultar cadastros de pacientes.'],
            ['name' => 'patients.create', 'label' => 'Pacientes: criar', 'module' => 'patients', 'action' => 'create', 'description' => 'Criar cadastros de pacientes.'],
            ['name' => 'patients.update', 'label' => 'Pacientes: atualizar', 'module' => 'patients', 'action' => 'update', 'description' => 'Atualizar cadastros de pacientes.'],
            ['name' => 'patients.delete', 'label' => 'Pacientes: excluir', 'module' => 'patients', 'action' => 'delete', 'description' => 'Excluir cadastros sob politica restrita.'],
            ['name' => 'patients.activate', 'label' => 'Pacientes: ativar', 'module' => 'patients', 'action' => 'activate', 'description' => 'Reativar pacientes no cadastro clínico.'],
            ['name' => 'patients.deactivate', 'label' => 'Pacientes: desativar', 'module' => 'patients', 'action' => 'deactivate', 'description' => 'Inativar pacientes administrativamente.'],
            ['name' => 'patients.transfer', 'label' => 'Pacientes: transferir', 'module' => 'patients', 'action' => 'transfer', 'description' => 'Transferir paciente entre unidades.'],
            ['name' => 'patients.mark_deceased', 'label' => 'Pacientes: marcar óbito', 'module' => 'patients', 'action' => 'mark_deceased', 'description' => 'Registrar óbito do paciente.'],
            ['name' => 'clinical_records.manage', 'label' => 'Prontuário: gerenciar', 'module' => 'clinical_records', 'action' => 'manage', 'description' => 'Atualizar prontuário, evoluções e alertas no fluxo legado protegido.'],
            ['name' => 'patient_documents.view', 'label' => 'Documentos do paciente: visualizar', 'module' => 'patient_documents', 'action' => 'view', 'description' => 'Consultar documentos clínicos e administrativos do paciente.'],
            ['name' => 'patient_documents.upload', 'label' => 'Documentos do paciente: enviar', 'module' => 'patient_documents', 'action' => 'upload', 'description' => 'Enviar documentos para storage privado.'],
            ['name' => 'patient_documents.update', 'label' => 'Documentos do paciente: atualizar', 'module' => 'patient_documents', 'action' => 'update', 'description' => 'Atualizar metadados e versões documentais.'],
            ['name' => 'patient_documents.download', 'label' => 'Documentos do paciente: baixar', 'module' => 'patient_documents', 'action' => 'download', 'description' => 'Baixar documentos por controller autorizado.'],
            ['name' => 'patient_documents.approve', 'label' => 'Documentos do paciente: aprovar', 'module' => 'patient_documents', 'action' => 'approve', 'description' => 'Aprovar documentos pendentes.'],
            ['name' => 'patient_documents.reject', 'label' => 'Documentos do paciente: rejeitar', 'module' => 'patient_documents', 'action' => 'reject', 'description' => 'Rejeitar documentos com justificativa.'],
            ['name' => 'patient_documents.archive', 'label' => 'Documentos do paciente: arquivar', 'module' => 'patient_documents', 'action' => 'archive', 'description' => 'Arquivar documentos sem excluir arquivo físico.'],
            ['name' => 'patient_documents.manage_categories', 'label' => 'Documentos do paciente: categorias', 'module' => 'patient_documents', 'action' => 'manage_categories', 'description' => 'Gerenciar categorias documentais.'],
            ['name' => 'patient_documents.view_sensitive', 'label' => 'Documentos do paciente: sensíveis', 'module' => 'patient_documents', 'action' => 'view_sensitive', 'description' => 'Visualizar documentos classificados como sensíveis.'],
            ['name' => 'patient_timeline.view', 'label' => 'Timeline do paciente: visualizar', 'module' => 'patient_timeline', 'action' => 'view', 'description' => 'Visualizar histórico clínico consolidado.'],
            ['name' => 'patient_timeline.create', 'label' => 'Timeline do paciente: criar', 'module' => 'patient_timeline', 'action' => 'create', 'description' => 'Registrar eventos manuais na timeline.'],
            ['name' => 'patient_timeline.update', 'label' => 'Timeline do paciente: atualizar', 'module' => 'patient_timeline', 'action' => 'update', 'description' => 'Atualizar eventos manuais da timeline.'],
            ['name' => 'patient_timeline.delete', 'label' => 'Timeline do paciente: remover', 'module' => 'patient_timeline', 'action' => 'delete', 'description' => 'Remover eventos da timeline.'],
            ['name' => 'patient_timeline.pin', 'label' => 'Timeline do paciente: fixar', 'module' => 'patient_timeline', 'action' => 'pin', 'description' => 'Fixar eventos importantes.'],
            ['name' => 'patient_timeline.view_restricted', 'label' => 'Timeline do paciente: restritos', 'module' => 'patient_timeline', 'action' => 'view_restricted', 'description' => 'Visualizar eventos restritos.'],
            ['name' => 'patient_timeline.view_confidential', 'label' => 'Timeline do paciente: confidenciais', 'module' => 'patient_timeline', 'action' => 'view_confidential', 'description' => 'Visualizar eventos confidenciais.'],
            ['name' => 'patient_timeline.advanced_view', 'label' => 'Timeline do paciente: avançada', 'module' => 'patient_timeline', 'action' => 'advanced_view', 'description' => 'Visualizar timeline clínica avançada com filtros e insights.'],
            ['name' => 'patient_timeline.review', 'label' => 'Timeline do paciente: revisar', 'module' => 'patient_timeline', 'action' => 'review', 'description' => 'Marcar eventos da timeline como revisados.'],
            ['name' => 'patient_timeline.require_attention', 'label' => 'Timeline do paciente: exigir atenção', 'module' => 'patient_timeline', 'action' => 'require_attention', 'description' => 'Sinalizar eventos que exigem atenção clínica.'],
            ['name' => 'patient_timeline.manage_patient_visibility', 'label' => 'Timeline do paciente: visibilidade no portal', 'module' => 'patient_timeline', 'action' => 'manage_patient_visibility', 'description' => 'Liberar ou ocultar eventos da timeline no portal do paciente.'],
            ['name' => 'patient_timeline.export', 'label' => 'Timeline do paciente: exportar', 'module' => 'patient_timeline', 'action' => 'export', 'description' => 'Exportar timeline clínica em formato controlado.'],
            ['name' => 'patient_timeline.print', 'label' => 'Timeline do paciente: imprimir', 'module' => 'patient_timeline', 'action' => 'print', 'description' => 'Gerar visão de impressão da timeline clínica.'],
            ['name' => 'patient_contacts.view', 'label' => 'Contatos do paciente: visualizar', 'module' => 'patient_contacts', 'action' => 'view', 'description' => 'Consultar familiares, responsáveis e contatos autorizados.'],
            ['name' => 'patient_contacts.create', 'label' => 'Contatos do paciente: criar', 'module' => 'patient_contacts', 'action' => 'create', 'description' => 'Cadastrar contatos familiares e legais.'],
            ['name' => 'patient_contacts.update', 'label' => 'Contatos do paciente: atualizar', 'module' => 'patient_contacts', 'action' => 'update', 'description' => 'Atualizar dados, responsabilidades e preferências.'],
            ['name' => 'patient_contacts.activate', 'label' => 'Contatos do paciente: ativar', 'module' => 'patient_contacts', 'action' => 'activate', 'description' => 'Reativar contatos do paciente.'],
            ['name' => 'patient_contacts.deactivate', 'label' => 'Contatos do paciente: desativar', 'module' => 'patient_contacts', 'action' => 'deactivate', 'description' => 'Inativar contatos sem excluir histórico.'],
            ['name' => 'patient_contacts.set_primary', 'label' => 'Contatos do paciente: principal', 'module' => 'patient_contacts', 'action' => 'set_primary', 'description' => 'Definir o contato principal ativo do paciente.'],
            ['name' => 'patient_contacts.view_sensitive_notes', 'label' => 'Contatos do paciente: notas sensíveis', 'module' => 'patient_contacts', 'action' => 'view_sensitive_notes', 'description' => 'Visualizar observações sensíveis de contato com auditoria LGPD.'],
            ['name' => 'patient_contacts.manage_authorizations', 'label' => 'Contatos do paciente: autorizações', 'module' => 'patient_contacts', 'action' => 'manage_authorizations', 'description' => 'Gerenciar autorizações clínicas, financeiras e documentais.'],
            ['name' => 'clinical_conditions.view', 'label' => 'Condições clínicas: visualizar', 'module' => 'clinical_conditions', 'action' => 'view', 'description' => 'Consultar comorbidades e condições clínicas permanentes.'],
            ['name' => 'clinical_conditions.create', 'label' => 'Condições clínicas: criar', 'module' => 'clinical_conditions', 'action' => 'create', 'description' => 'Registrar comorbidades, CID-10 e restrições assistenciais.'],
            ['name' => 'clinical_conditions.update', 'label' => 'Condições clínicas: atualizar', 'module' => 'clinical_conditions', 'action' => 'update', 'description' => 'Atualizar status, gravidade e alertas de condições clínicas.'],
            ['name' => 'clinical_conditions.resolve', 'label' => 'Condições clínicas: resolver', 'module' => 'clinical_conditions', 'action' => 'resolve', 'description' => 'Marcar condições clínicas como resolvidas.'],
            ['name' => 'patient_allergies.view', 'label' => 'Alergias do paciente: visualizar', 'module' => 'patient_allergies', 'action' => 'view', 'description' => 'Consultar alergias e alertas anafiláticos.'],
            ['name' => 'patient_allergies.create', 'label' => 'Alergias do paciente: criar', 'module' => 'patient_allergies', 'action' => 'create', 'description' => 'Registrar alergias, reações e condutas emergenciais.'],
            ['name' => 'patient_allergies.update', 'label' => 'Alergias do paciente: atualizar', 'module' => 'patient_allergies', 'action' => 'update', 'description' => 'Atualizar alergias e alertas críticos.'],
            ['name' => 'patient_risk_factors.view', 'label' => 'Fatores de risco: visualizar', 'module' => 'patient_risk_factors', 'action' => 'view', 'description' => 'Consultar fatores de risco clínicos.'],
            ['name' => 'patient_risk_factors.create', 'label' => 'Fatores de risco: criar', 'module' => 'patient_risk_factors', 'action' => 'create', 'description' => 'Registrar fatores de risco ativos.'],
            ['name' => 'patient_risk_factors.update', 'label' => 'Fatores de risco: atualizar', 'module' => 'patient_risk_factors', 'action' => 'update', 'description' => 'Atualizar fatores de risco e recomendações.'],
            ['name' => 'clinical_alerts.view', 'label' => 'Alertas clínicos: visualizar', 'module' => 'clinical_alerts', 'action' => 'view', 'description' => 'Visualizar alertas críticos consolidados do perfil clínico.'],
            ['name' => 'medical_appointments.view', 'label' => 'Agenda médica: visualizar', 'module' => 'medical_appointments', 'action' => 'view', 'description' => 'Visualizar consultas, calendário e agenda do dia.'],
            ['name' => 'medical_appointments.create', 'label' => 'Agenda médica: criar consulta', 'module' => 'medical_appointments', 'action' => 'create', 'description' => 'Agendar consultas médicas e retornos.'],
            ['name' => 'medical_appointments.update', 'label' => 'Agenda médica: atualizar consulta', 'module' => 'medical_appointments', 'action' => 'update', 'description' => 'Atualizar dados da consulta antes do atendimento.'],
            ['name' => 'medical_appointments.confirm', 'label' => 'Agenda médica: confirmar', 'module' => 'medical_appointments', 'action' => 'confirm', 'description' => 'Confirmar consulta agendada.'],
            ['name' => 'medical_appointments.check_in', 'label' => 'Agenda médica: check-in', 'module' => 'medical_appointments', 'action' => 'check_in', 'description' => 'Registrar chegada do paciente.'],
            ['name' => 'medical_appointments.start', 'label' => 'Agenda médica: iniciar atendimento', 'module' => 'medical_appointments', 'action' => 'start', 'description' => 'Iniciar atendimento e criar episódio assistencial.'],
            ['name' => 'medical_appointments.finish', 'label' => 'Agenda médica: finalizar atendimento', 'module' => 'medical_appointments', 'action' => 'finish', 'description' => 'Finalizar atendimento e registrar resumo no prontuário.'],
            ['name' => 'medical_appointments.cancel', 'label' => 'Agenda médica: cancelar', 'module' => 'medical_appointments', 'action' => 'cancel', 'description' => 'Cancelar consulta com motivo auditável.'],
            ['name' => 'medical_appointments.reschedule', 'label' => 'Agenda médica: reagendar', 'module' => 'medical_appointments', 'action' => 'reschedule', 'description' => 'Reagendar consulta preservando vínculo original.'],
            ['name' => 'medical_appointments.no_show', 'label' => 'Agenda médica: registrar falta', 'module' => 'medical_appointments', 'action' => 'no_show', 'description' => 'Registrar ausência do paciente.'],
            ['name' => 'medical_appointment_schedules.view', 'label' => 'Agenda profissional: visualizar', 'module' => 'medical_appointment_schedules', 'action' => 'view', 'description' => 'Visualizar agendas e disponibilidade profissional.'],
            ['name' => 'medical_appointment_schedules.manage', 'label' => 'Agenda profissional: gerenciar', 'module' => 'medical_appointment_schedules', 'action' => 'manage', 'description' => 'Criar e atualizar agenda profissional.'],
            ['name' => 'medical_appointment_blocks.view', 'label' => 'Bloqueios de agenda: visualizar', 'module' => 'medical_appointment_blocks', 'action' => 'view', 'description' => 'Visualizar bloqueios de horário.'],
            ['name' => 'medical_appointment_blocks.manage', 'label' => 'Bloqueios de agenda: gerenciar', 'module' => 'medical_appointment_blocks', 'action' => 'manage', 'description' => 'Criar e atualizar bloqueios de horário.'],
            ['name' => 'patient_portal.view', 'label' => 'Portal do paciente: visualizar', 'module' => 'patient_portal', 'action' => 'view', 'description' => 'Visualizar status de acesso do portal do paciente.'],
            ['name' => 'patient_portal.create_account', 'label' => 'Portal do paciente: criar conta', 'module' => 'patient_portal', 'action' => 'create_account', 'description' => 'Criar conta separada para acesso do paciente.'],
            ['name' => 'patient_portal.send_invite', 'label' => 'Portal do paciente: enviar convite', 'module' => 'patient_portal', 'action' => 'send_invite', 'description' => 'Gerar convite de ativação do portal.'],
            ['name' => 'patient_portal.deactivate', 'label' => 'Portal do paciente: desativar', 'module' => 'patient_portal', 'action' => 'deactivate', 'description' => 'Desativar ou reativar acesso do paciente.'],
            ['name' => 'patient_portal.reset_access', 'label' => 'Portal do paciente: resetar acesso', 'module' => 'patient_portal', 'action' => 'reset_access', 'description' => 'Resetar senha e gerar novo convite.'],
            ['name' => 'patient_portal.manage_visibility', 'label' => 'Portal do paciente: visibilidade', 'module' => 'patient_portal', 'action' => 'manage_visibility', 'description' => 'Gerenciar exposição de documentos e timeline ao paciente.'],
            ['name' => 'soap_notes.view', 'label' => 'Evolução SOAP: visualizar', 'module' => 'soap_notes', 'action' => 'view', 'description' => 'Visualizar evoluções médicas SOAP no prontuário.'],
            ['name' => 'soap_notes.create', 'label' => 'Evolução SOAP: criar', 'module' => 'soap_notes', 'action' => 'create', 'description' => 'Criar rascunhos de evolução médica SOAP.'],
            ['name' => 'soap_notes.update', 'label' => 'Evolução SOAP: atualizar', 'module' => 'soap_notes', 'action' => 'update', 'description' => 'Atualizar rascunhos de evolução SOAP.'],
            ['name' => 'soap_notes.finalize', 'label' => 'Evolução SOAP: finalizar', 'module' => 'soap_notes', 'action' => 'finalize', 'description' => 'Finalizar evolução SOAP e gerar entrada no prontuário.'],
            ['name' => 'soap_notes.correct', 'label' => 'Evolução SOAP: corrigir', 'module' => 'soap_notes', 'action' => 'correct', 'description' => 'Registrar correção formal sem sobrescrever evolução finalizada.'],
            ['name' => 'soap_notes.cancel', 'label' => 'Evolução SOAP: cancelar', 'module' => 'soap_notes', 'action' => 'cancel', 'description' => 'Cancelar evolução com justificativa auditável.'],
            ['name' => 'soap_notes.view_confidential', 'label' => 'Evolução SOAP: confidencial', 'module' => 'soap_notes', 'action' => 'view_confidential', 'description' => 'Visualizar evoluções SOAP confidenciais.'],
            ['name' => 'multidisciplinary_notes.view', 'label' => 'Evolução multidisciplinar: visualizar', 'module' => 'multidisciplinary_notes', 'action' => 'view', 'description' => 'Visualizar notas multidisciplinares do prontuário.'],
            ['name' => 'multidisciplinary_notes.create', 'label' => 'Evolução multidisciplinar: criar', 'module' => 'multidisciplinary_notes', 'action' => 'create', 'description' => 'Criar rascunhos multidisciplinares.'],
            ['name' => 'multidisciplinary_notes.update', 'label' => 'Evolução multidisciplinar: atualizar', 'module' => 'multidisciplinary_notes', 'action' => 'update', 'description' => 'Atualizar rascunhos multidisciplinares.'],
            ['name' => 'multidisciplinary_notes.finalize', 'label' => 'Evolução multidisciplinar: finalizar', 'module' => 'multidisciplinary_notes', 'action' => 'finalize', 'description' => 'Finalizar nota multidisciplinar e gerar entrada no prontuário.'],
            ['name' => 'multidisciplinary_notes.correct', 'label' => 'Evolução multidisciplinar: corrigir', 'module' => 'multidisciplinary_notes', 'action' => 'correct', 'description' => 'Registrar correção formal de nota multidisciplinar.'],
            ['name' => 'multidisciplinary_notes.cancel', 'label' => 'Evolução multidisciplinar: cancelar', 'module' => 'multidisciplinary_notes', 'action' => 'cancel', 'description' => 'Cancelar nota multidisciplinar com justificativa.'],
            ['name' => 'multidisciplinary_notes.view_confidential', 'label' => 'Evolução multidisciplinar: confidencial', 'module' => 'multidisciplinary_notes', 'action' => 'view_confidential', 'description' => 'Visualizar notas multidisciplinares confidenciais.'],
            ['name' => 'multidisciplinary_notes.nursing', 'label' => 'Evolução multidisciplinar: enfermagem', 'module' => 'multidisciplinary_notes', 'action' => 'nursing', 'description' => 'Registrar notas de enfermagem.'],
            ['name' => 'multidisciplinary_notes.nutrition', 'label' => 'Evolução multidisciplinar: nutrição', 'module' => 'multidisciplinary_notes', 'action' => 'nutrition', 'description' => 'Registrar notas de nutrição.'],
            ['name' => 'multidisciplinary_notes.psychology', 'label' => 'Evolução multidisciplinar: psicologia', 'module' => 'multidisciplinary_notes', 'action' => 'psychology', 'description' => 'Registrar notas de psicologia.'],
            ['name' => 'multidisciplinary_notes.physiotherapy', 'label' => 'Evolução multidisciplinar: fisioterapia', 'module' => 'multidisciplinary_notes', 'action' => 'physiotherapy', 'description' => 'Registrar notas de fisioterapia.'],
            ['name' => 'multidisciplinary_notes.social_work', 'label' => 'Evolução multidisciplinar: assistência social', 'module' => 'multidisciplinary_notes', 'action' => 'social_work', 'description' => 'Registrar notas de assistência social.'],
            ['name' => 'multidisciplinary_notes.pharmacy', 'label' => 'Evolução multidisciplinar: farmácia', 'module' => 'multidisciplinary_notes', 'action' => 'pharmacy', 'description' => 'Registrar notas de farmácia clínica.'],
            ['name' => 'medical_prescriptions.view', 'label' => 'Prescrições médicas: visualizar', 'module' => 'medical_prescriptions', 'action' => 'view', 'description' => 'Visualizar prescrições médicas no prontuário.'],
            ['name' => 'medical_prescriptions.create', 'label' => 'Prescrições médicas: criar', 'module' => 'medical_prescriptions', 'action' => 'create', 'description' => 'Criar prescrições médicas em rascunho.'],
            ['name' => 'medical_prescriptions.update', 'label' => 'Prescrições médicas: atualizar', 'module' => 'medical_prescriptions', 'action' => 'update', 'description' => 'Atualizar prescrições médicas em rascunho.'],
            ['name' => 'medical_prescriptions.finalize', 'label' => 'Prescrições médicas: finalizar', 'module' => 'medical_prescriptions', 'action' => 'finalize', 'description' => 'Finalizar prescrição e gerar entrada no prontuário.'],
            ['name' => 'medical_prescriptions.cancel', 'label' => 'Prescrições médicas: cancelar', 'module' => 'medical_prescriptions', 'action' => 'cancel', 'description' => 'Cancelar prescrição médica com justificativa.'],
            ['name' => 'medical_prescriptions.suspend', 'label' => 'Prescrições médicas: suspender', 'module' => 'medical_prescriptions', 'action' => 'suspend', 'description' => 'Suspender prescrição médica com rastreabilidade.'],
            ['name' => 'medical_prescription_items.manage', 'label' => 'Itens de prescrição: gerenciar', 'module' => 'medical_prescription_items', 'action' => 'manage', 'description' => 'Incluir, atualizar, suspender e cancelar itens da prescrição.'],
            ['name' => 'medical_prescriptions.view_confidential', 'label' => 'Prescrições médicas: confidencial', 'module' => 'medical_prescriptions', 'action' => 'view_confidential', 'description' => 'Visualizar prescrições classificadas como confidenciais.'],
            ['name' => 'exam_requests.view', 'label' => 'Exames: visualizar solicitações', 'module' => 'exam_requests', 'action' => 'view', 'description' => 'Visualizar solicitações e histórico de exames.'],
            ['name' => 'exam_requests.create', 'label' => 'Exames: criar solicitação', 'module' => 'exam_requests', 'action' => 'create', 'description' => 'Criar pedidos de exames vinculados ao prontuário.'],
            ['name' => 'exam_requests.update', 'label' => 'Exames: atualizar solicitação', 'module' => 'exam_requests', 'action' => 'update', 'description' => 'Atualizar solicitações e itens de exames.'],
            ['name' => 'exam_requests.submit', 'label' => 'Exames: enviar solicitação', 'module' => 'exam_requests', 'action' => 'submit', 'description' => 'Enviar pedido de exame para fluxo assistencial.'],
            ['name' => 'exam_requests.cancel', 'label' => 'Exames: cancelar solicitação', 'module' => 'exam_requests', 'action' => 'cancel', 'description' => 'Cancelar pedido de exame com justificativa auditável.'],
            ['name' => 'exam_results.view', 'label' => 'Resultados: visualizar', 'module' => 'exam_results', 'action' => 'view', 'description' => 'Visualizar resultados de exames.'],
            ['name' => 'exam_results.create', 'label' => 'Resultados: lançar', 'module' => 'exam_results', 'action' => 'create', 'description' => 'Lançar resultado manual de exame.'],
            ['name' => 'exam_results.review', 'label' => 'Resultados: revisar', 'module' => 'exam_results', 'action' => 'review', 'description' => 'Revisar resultados e críticos.'],
            ['name' => 'exam_results.download', 'label' => 'Resultados: baixar', 'module' => 'exam_results', 'action' => 'download', 'description' => 'Baixar laudos e anexos de resultados.'],
            ['name' => 'exam_catalog.view', 'label' => 'Catálogo de exames: visualizar', 'module' => 'exam_catalog', 'action' => 'view', 'description' => 'Buscar catálogo controlado de exames.'],
            ['name' => 'exam_catalog.manage', 'label' => 'Catálogo de exames: gerenciar', 'module' => 'exam_catalog', 'action' => 'manage', 'description' => 'Gerenciar catálogo inicial de exames.'],
            ['name' => 'exam_attachments.upload', 'label' => 'Anexos de exame: enviar', 'module' => 'exam_attachments', 'action' => 'upload', 'description' => 'Enviar anexos de resultado para storage privado.'],
            ['name' => 'exam_attachments.download', 'label' => 'Anexos de exame: baixar', 'module' => 'exam_attachments', 'action' => 'download', 'description' => 'Baixar anexos de exame por controller autorizado.'],
            ['name' => 'diagnoses.view', 'label' => 'Diagnósticos: visualizar', 'module' => 'diagnoses', 'action' => 'view', 'description' => 'Visualizar diagnósticos CID/CIAP do paciente.'],
            ['name' => 'diagnoses.create', 'label' => 'Diagnósticos: criar', 'module' => 'diagnoses', 'action' => 'create', 'description' => 'Registrar diagnóstico, hipótese ou diagnóstico histórico.'],
            ['name' => 'diagnoses.update', 'label' => 'Diagnósticos: atualizar', 'module' => 'diagnoses', 'action' => 'update', 'description' => 'Atualizar dados diagnósticos em prontuário.'],
            ['name' => 'diagnoses.confirm', 'label' => 'Diagnósticos: confirmar', 'module' => 'diagnoses', 'action' => 'confirm', 'description' => 'Confirmar diagnóstico e registrar data clínica.'],
            ['name' => 'diagnoses.rule_out', 'label' => 'Diagnósticos: descartar', 'module' => 'diagnoses', 'action' => 'rule_out', 'description' => 'Descartar hipótese diagnóstica.'],
            ['name' => 'diagnoses.resolve', 'label' => 'Diagnósticos: resolver', 'module' => 'diagnoses', 'action' => 'resolve', 'description' => 'Resolver diagnóstico ativo.'],
            ['name' => 'diagnoses.set_primary', 'label' => 'Diagnósticos: definir principal', 'module' => 'diagnoses', 'action' => 'set_primary', 'description' => 'Definir diagnóstico principal ativo do paciente.'],
            ['name' => 'diagnostic_codes.search', 'label' => 'CID/CIAP: buscar', 'module' => 'diagnostic_codes', 'action' => 'search', 'description' => 'Buscar referências CID-10 e CIAP-2 controladas.'],
            ['name' => 'diagnostic_codes.manage', 'label' => 'CID/CIAP: gerenciar', 'module' => 'diagnostic_codes', 'action' => 'manage', 'description' => 'Gerenciar referências diagnósticas customizadas.'],
            ['name' => 'clinical.view', 'label' => 'Clínico: visualizar', 'module' => 'clinical', 'action' => 'view', 'description' => 'Acessar dados clínicos e prontuário.'],
            ['name' => 'clinical.manage', 'label' => 'Clínico: gerenciar', 'module' => 'clinical', 'action' => 'manage', 'description' => 'Gerenciar evoluções, prescrições e informações clínicas.'],
            ['name' => 'clinical_records.view', 'label' => 'Prontuário legado: visualizar', 'module' => 'clinical_records', 'action' => 'view', 'description' => 'Acessar telas legadas de prontuário, evoluções, prescrições, exames e documentos clínicos.'],
            ['name' => 'dialysis.view', 'label' => 'Hemodiálise: visualizar', 'module' => 'dialysis', 'action' => 'view', 'description' => 'Consultar agenda e operação de hemodiálise.'],
            ['name' => 'dialysis.manage', 'label' => 'Hemodiálise: gerenciar', 'module' => 'dialysis', 'action' => 'manage', 'description' => 'Gerenciar sessões, máquinas, cadeiras e operação HD.'],
            ['name' => 'hemodialysis_schedule.view', 'label' => 'Agenda HD: visualizar', 'module' => 'hemodialysis_schedule', 'action' => 'view', 'description' => 'Visualizar agenda operacional HD.'],
            ['name' => 'hemodialysis_schedule.board', 'label' => 'Agenda HD: board', 'module' => 'hemodialysis_schedule', 'action' => 'board', 'description' => 'Visualizar mapa operacional da agenda HD.'],
            ['name' => 'hemodialysis_schedule.manage', 'label' => 'Agenda HD: gerenciar', 'module' => 'hemodialysis_schedule', 'action' => 'manage', 'description' => 'Criar escalas e encaixes HD.'],
            ['name' => 'hemodialysis_schedule.generate', 'label' => 'Agenda HD: gerar ocorrências', 'module' => 'hemodialysis_schedule', 'action' => 'generate', 'description' => 'Gerar ocorrências recorrentes por período.'],
            ['name' => 'hemodialysis_schedule.confirm', 'label' => 'Agenda HD: confirmar', 'module' => 'hemodialysis_schedule', 'action' => 'confirm', 'description' => 'Confirmar ocorrência operacional.'],
            ['name' => 'hemodialysis_schedule.cancel', 'label' => 'Agenda HD: cancelar', 'module' => 'hemodialysis_schedule', 'action' => 'cancel', 'description' => 'Cancelar ocorrência com motivo.'],
            ['name' => 'hemodialysis_schedule.reschedule', 'label' => 'Agenda HD: reagendar', 'module' => 'hemodialysis_schedule', 'action' => 'reschedule', 'description' => 'Reagendar ocorrência com validação de conflito.'],
            ['name' => 'hemodialysis_schedule.generate_session', 'label' => 'Agenda HD: gerar sessão', 'module' => 'hemodialysis_schedule', 'action' => 'generate_session', 'description' => 'Gerar sessão real a partir de ocorrência confirmada.'],
            ['name' => 'hemodialysis_shifts.view', 'label' => 'Turnos HD: visualizar', 'module' => 'hemodialysis_shifts', 'action' => 'view', 'description' => 'Visualizar turnos HD.'],
            ['name' => 'hemodialysis_shifts.manage', 'label' => 'Turnos HD: gerenciar', 'module' => 'hemodialysis_shifts', 'action' => 'manage', 'description' => 'Gerenciar turnos HD.'],
            ['name' => 'hemodialysis_schedule_blocks.view', 'label' => 'Bloqueios HD: visualizar', 'module' => 'hemodialysis_schedule_blocks', 'action' => 'view', 'description' => 'Visualizar bloqueios operacionais HD.'],
            ['name' => 'hemodialysis_schedule_blocks.manage', 'label' => 'Bloqueios HD: gerenciar', 'module' => 'hemodialysis_schedule_blocks', 'action' => 'manage', 'description' => 'Gerenciar bloqueios operacionais HD.'],
            ['name' => 'dialysis_facility.view', 'label' => 'Estrutura HD: visualizar', 'module' => 'dialysis_facility', 'action' => 'view', 'description' => 'Visualizar estrutura física e capacidade do centro de hemodiálise.'],
            ['name' => 'dialysis_facility.manage', 'label' => 'Estrutura HD: gerenciar', 'module' => 'dialysis_facility', 'action' => 'manage', 'description' => 'Gerenciar estrutura física do centro de hemodiálise.'],
            ['name' => 'dialysis_sectors.view', 'label' => 'Setores HD: visualizar', 'module' => 'dialysis_sectors', 'action' => 'view', 'description' => 'Visualizar setores do centro HD.'],
            ['name' => 'dialysis_sectors.create', 'label' => 'Setores HD: criar', 'module' => 'dialysis_sectors', 'action' => 'create', 'description' => 'Criar setores do centro HD.'],
            ['name' => 'dialysis_sectors.update', 'label' => 'Setores HD: atualizar', 'module' => 'dialysis_sectors', 'action' => 'update', 'description' => 'Atualizar setores do centro HD.'],
            ['name' => 'dialysis_sectors.delete', 'label' => 'Setores HD: excluir', 'module' => 'dialysis_sectors', 'action' => 'delete', 'description' => 'Excluir setores quando permitido.'],
            ['name' => 'dialysis_rooms.view', 'label' => 'Salas HD: visualizar', 'module' => 'dialysis_rooms', 'action' => 'view', 'description' => 'Visualizar salas HD.'],
            ['name' => 'dialysis_rooms.create', 'label' => 'Salas HD: criar', 'module' => 'dialysis_rooms', 'action' => 'create', 'description' => 'Criar salas HD.'],
            ['name' => 'dialysis_rooms.update', 'label' => 'Salas HD: atualizar', 'module' => 'dialysis_rooms', 'action' => 'update', 'description' => 'Atualizar salas HD.'],
            ['name' => 'dialysis_rooms.delete', 'label' => 'Salas HD: excluir', 'module' => 'dialysis_rooms', 'action' => 'delete', 'description' => 'Excluir salas quando permitido.'],
            ['name' => 'dialysis_stations.view', 'label' => 'Posições HD: visualizar', 'module' => 'dialysis_stations', 'action' => 'view', 'description' => 'Visualizar cadeiras, poltronas e leitos HD.'],
            ['name' => 'dialysis_stations.create', 'label' => 'Posições HD: criar', 'module' => 'dialysis_stations', 'action' => 'create', 'description' => 'Criar posições HD.'],
            ['name' => 'dialysis_stations.update', 'label' => 'Posições HD: atualizar', 'module' => 'dialysis_stations', 'action' => 'update', 'description' => 'Atualizar posições HD.'],
            ['name' => 'dialysis_stations.change_status', 'label' => 'Posições HD: mudar status', 'module' => 'dialysis_stations', 'action' => 'change_status', 'description' => 'Mudar status operacional de posições HD.'],
            ['name' => 'dialysis_machines.view', 'label' => 'Máquinas HD: visualizar', 'module' => 'dialysis_machines', 'action' => 'view', 'description' => 'Visualizar cadastro técnico-operacional de máquinas HD.'],
            ['name' => 'dialysis_machines.create', 'label' => 'Máquinas HD: criar', 'module' => 'dialysis_machines', 'action' => 'create', 'description' => 'Cadastrar máquinas de hemodiálise.'],
            ['name' => 'dialysis_machines.update', 'label' => 'Máquinas HD: atualizar', 'module' => 'dialysis_machines', 'action' => 'update', 'description' => 'Atualizar ficha técnica e operacional de máquinas HD.'],
            ['name' => 'dialysis_machines.change_status', 'label' => 'Máquinas HD: mudar status', 'module' => 'dialysis_machines', 'action' => 'change_status', 'description' => 'Alterar status operacional de máquinas HD.'],
            ['name' => 'dialysis_machines.move', 'label' => 'Máquinas HD: movimentar', 'module' => 'dialysis_machines', 'action' => 'move', 'description' => 'Mover máquinas entre salas e posições.'],
            ['name' => 'dialysis_machines.retire', 'label' => 'Máquinas HD: aposentar', 'module' => 'dialysis_machines', 'action' => 'retire', 'description' => 'Aposentar máquina com rastreabilidade.'],
            ['name' => 'dialysis_machines.block', 'label' => 'Máquinas HD: bloquear', 'module' => 'dialysis_machines', 'action' => 'block', 'description' => 'Bloquear e desbloquear máquinas por segurança operacional.'],
            ['name' => 'dialysis_machine_events.view', 'label' => 'Eventos técnicos HD: visualizar', 'module' => 'dialysis_machine_events', 'action' => 'view', 'description' => 'Visualizar histórico técnico de máquinas HD.'],
            ['name' => 'dialysis_machine_events.create', 'label' => 'Eventos técnicos HD: criar', 'module' => 'dialysis_machine_events', 'action' => 'create', 'description' => 'Registrar manutenção, falha, calibração ou observação técnica.'],
            ['name' => 'dialysis_machine_events.resolve', 'label' => 'Eventos técnicos HD: resolver', 'module' => 'dialysis_machine_events', 'action' => 'resolve', 'description' => 'Resolver eventos técnicos abertos.'],
            ['name' => 'dialysis_machine_maintenance.view', 'label' => 'Manutenção HD: visualizar', 'module' => 'dialysis_machine_maintenance', 'action' => 'view', 'description' => 'Visualizar vencimentos, calibrações e eventos críticos de máquinas.'],
            ['name' => 'hemodialysis_sessions.view', 'label' => 'Sessões HD: visualizar', 'module' => 'hemodialysis_sessions', 'action' => 'view', 'description' => 'Visualizar sessões reais de hemodiálise.'],
            ['name' => 'hemodialysis_sessions.create', 'label' => 'Sessões HD: criar', 'module' => 'hemodialysis_sessions', 'action' => 'create', 'description' => 'Agendar ou criar sessões de hemodiálise.'],
            ['name' => 'hemodialysis_sessions.update', 'label' => 'Sessões HD: atualizar', 'module' => 'hemodialysis_sessions', 'action' => 'update', 'description' => 'Atualizar dados operacionais da sessão.'],
            ['name' => 'hemodialysis_sessions.start', 'label' => 'Sessões HD: iniciar', 'module' => 'hemodialysis_sessions', 'action' => 'start', 'description' => 'Iniciar sessão e ocupar máquina/estação.'],
            ['name' => 'hemodialysis_sessions.end', 'label' => 'Sessões HD: encerrar', 'module' => 'hemodialysis_sessions', 'action' => 'end', 'description' => 'Encerrar sessão, liberar recursos e registrar resumo.'],
            ['name' => 'hemodialysis_sessions.cancel', 'label' => 'Sessões HD: cancelar', 'module' => 'hemodialysis_sessions', 'action' => 'cancel', 'description' => 'Cancelar sessão com justificativa.'],
            ['name' => 'hemodialysis_measurements.view', 'label' => 'Medições HD: visualizar', 'module' => 'hemodialysis_measurements', 'action' => 'view', 'description' => 'Visualizar sinais e parâmetros durante sessão HD.'],
            ['name' => 'hemodialysis_measurements.create', 'label' => 'Medições HD: lançar', 'module' => 'hemodialysis_measurements', 'action' => 'create', 'description' => 'Registrar sinais vitais e parâmetros básicos.'],
            ['name' => 'hemodialysis_incidents.create', 'label' => 'Intercorrências HD: lançar', 'module' => 'hemodialysis_incidents', 'action' => 'create', 'description' => 'Registrar intercorrências durante sessão HD.'],
            ['name' => 'hemodialysis_incidents.resolve', 'label' => 'Intercorrências HD: resolver', 'module' => 'hemodialysis_incidents', 'action' => 'resolve', 'description' => 'Registrar resolução e desfecho de intercorrência.'],
            ['name' => 'hemodialysis_incidents.review', 'label' => 'Intercorrências HD: revisar', 'module' => 'hemodialysis_incidents', 'action' => 'review', 'description' => 'Solicitar ou realizar revisão médica.'],
            ['name' => 'hemodialysis_board.view', 'label' => 'Board HD: visualizar', 'module' => 'hemodialysis_board', 'action' => 'view', 'description' => 'Visualizar board operacional da sala HD.'],
            ['name' => 'dialysis_room_dashboard.view', 'label' => 'Dashboard Sala HD: visualizar', 'module' => 'dialysis_room_dashboard', 'action' => 'view', 'description' => 'Acessar o centro visual da sala de hemodiálise.'],
            ['name' => 'dialysis_room_dashboard.live_data', 'label' => 'Dashboard Sala HD: dados vivos', 'module' => 'dialysis_room_dashboard', 'action' => 'live_data', 'description' => 'Consumir dados JSON por polling seguro da sala HD.'],
            ['name' => 'dialysis_room_dashboard.quick_actions', 'label' => 'Dashboard Sala HD: ações rápidas', 'module' => 'dialysis_room_dashboard', 'action' => 'quick_actions', 'description' => 'Executar ações rápidas operacionais a partir do dashboard da sala HD.'],
            ['name' => 'dialysis_room_dashboard.medical_view', 'label' => 'Dashboard Sala HD: visão médica', 'module' => 'dialysis_room_dashboard', 'action' => 'medical_view', 'description' => 'Visualizar eventos críticos e dados clínicos na sala HD.'],
            ['name' => 'dialysis_room_dashboard.nursing_view', 'label' => 'Dashboard Sala HD: visão enfermagem', 'module' => 'dialysis_room_dashboard', 'action' => 'nursing_view', 'description' => 'Visualizar operação assistencial e ações de enfermagem na sala HD.'],
            ['name' => 'dialysis_indicators.view', 'label' => 'Indicadores dialíticos: visualizar', 'module' => 'dialysis_indicators', 'action' => 'view', 'description' => 'Visualizar Kt/V, URR, UF rate e adequação dialítica.'],
            ['name' => 'dialysis_indicators.calculate', 'label' => 'Indicadores dialíticos: calcular', 'module' => 'dialysis_indicators', 'action' => 'calculate', 'description' => 'Disparar cálculo de indicadores por sessão.'],
            ['name' => 'dialysis_indicators.input_lab_data', 'label' => 'Indicadores dialíticos: dados laboratoriais', 'module' => 'dialysis_indicators', 'action' => 'input_lab_data', 'description' => 'Inserir BUN, creatinina e pesos para cálculo.'],
            ['name' => 'dialysis_indicators.view_trends', 'label' => 'Indicadores dialíticos: tendências', 'module' => 'dialysis_indicators', 'action' => 'view_trends', 'description' => 'Visualizar tendências de adequação por paciente.'],
            ['name' => 'dialysis_indicators.view_adequacy_report', 'label' => 'Indicadores dialíticos: relatório', 'module' => 'dialysis_indicators', 'action' => 'view_adequacy_report', 'description' => 'Visualizar relatório de adequação por unidade.'],
            ['name' => 'dialysis_indicators.export_report', 'label' => 'Indicadores dialíticos: exportar', 'module' => 'dialysis_indicators', 'action' => 'export_report', 'description' => 'Exportar relatório de adequação dialítica.'],
            ['name' => 'dialysis_indicators.recalculate', 'label' => 'Indicadores dialíticos: recalcular', 'module' => 'dialysis_indicators', 'action' => 'recalculate', 'description' => 'Recalcular indicadores com rastreabilidade.'],
            ['name' => 'clinical_protocols.view', 'label' => 'Protocolos clínicos: visualizar', 'module' => 'clinical_protocols', 'action' => 'view', 'description' => 'Visualizar protocolos, recomendações e histórico assistido.'],
            ['name' => 'clinical_protocols.execute', 'label' => 'Protocolos clínicos: executar', 'module' => 'clinical_protocols', 'action' => 'execute', 'description' => 'Executar avaliação assistida de protocolos sem aplicar condutas automaticamente.'],
            ['name' => 'clinical_protocols.approve', 'label' => 'Protocolos clínicos: aprovar', 'module' => 'clinical_protocols', 'action' => 'approve', 'description' => 'Aprovar ou rejeitar recomendações clínicas com justificativa.'],
            ['name' => 'clinical_protocols.manage', 'label' => 'Protocolos clínicos: gerenciar', 'module' => 'clinical_protocols', 'action' => 'manage', 'description' => 'Gerenciar protocolos, regras e parametrizações clínicas.'],
            ['name' => 'clinical_protocols.audit', 'label' => 'Protocolos clínicos: auditoria', 'module' => 'clinical_protocols', 'action' => 'audit', 'description' => 'Auditar avaliações, recomendações e decisões de protocolos.'],
            ['name' => 'nursing_sae.view', 'label' => 'SAE: visualizar', 'module' => 'nursing_sae', 'action' => 'view', 'description' => 'Visualizar SAE, plano assistencial e evoluções de enfermagem.'],
            ['name' => 'nursing_sae.create', 'label' => 'SAE: abrir', 'module' => 'nursing_sae', 'action' => 'create', 'description' => 'Abrir SAE vinculada ao paciente ou sessão HD.'],
            ['name' => 'nursing_sae.update', 'label' => 'SAE: atualizar', 'module' => 'nursing_sae', 'action' => 'update', 'description' => 'Registrar histórico, diagnósticos, planos, prescrições, evoluções e riscos.'],
            ['name' => 'nursing_sae.close', 'label' => 'SAE: fechar', 'module' => 'nursing_sae', 'action' => 'close', 'description' => 'Fechar SAE após validação do fluxo obrigatório.'],
            ['name' => 'nursing_sae.check_interventions', 'label' => 'SAE: checar intervenções', 'module' => 'nursing_sae', 'action' => 'check_interventions', 'description' => 'Checar prescrições de enfermagem com rastreabilidade.'],
            ['name' => 'nursing_sae.dashboard', 'label' => 'SAE: dashboard', 'module' => 'nursing_sae', 'action' => 'dashboard', 'description' => 'Acessar indicadores operacionais de enfermagem.'],
            ['name' => 'nursing_sae.audit', 'label' => 'SAE: auditoria', 'module' => 'nursing_sae', 'action' => 'audit', 'description' => 'Auditar registros e eventos SAE.'],
            ['name' => 'nursing_sae.nanda.view', 'label' => 'SAE NANDA: visualizar', 'module' => 'nursing_sae', 'action' => 'nanda.view', 'description' => 'Consultar catálogo NANDA estruturado.'],
            ['name' => 'nursing_sae.nanda.suggest', 'label' => 'SAE NANDA: sugerir', 'module' => 'nursing_sae', 'action' => 'nanda.suggest', 'description' => 'Visualizar sugestões NANDA baseadas em contexto clínico.'],
            ['name' => 'nursing_sae.nanda.link', 'label' => 'SAE NANDA: vincular', 'module' => 'nursing_sae', 'action' => 'nanda.link', 'description' => 'Vincular diagnóstico SAE ao catálogo NANDA.'],
            ['name' => 'nursing_sae.nanda.manage_catalog', 'label' => 'SAE NANDA: gerenciar catálogo', 'module' => 'nursing_sae', 'action' => 'nanda.manage_catalog', 'description' => 'Gerenciar catálogo NANDA institucional.'],
            ['name' => 'nursing_sae.nic.view', 'label' => 'SAE NIC: visualizar', 'module' => 'nursing_sae', 'action' => 'nic.view', 'description' => 'Consultar catálogo NIC estruturado.'],
            ['name' => 'nursing_sae.nic.suggest', 'label' => 'SAE NIC: sugerir', 'module' => 'nursing_sae', 'action' => 'nic.suggest', 'description' => 'Visualizar sugestões NIC baseadas em NANDA e contexto HD.'],
            ['name' => 'nursing_sae.nic.prescribe', 'label' => 'SAE NIC: prescrever', 'module' => 'nursing_sae', 'action' => 'nic.prescribe', 'description' => 'Criar prescrição de enfermagem baseada em NIC com confirmação profissional.'],
            ['name' => 'nursing_sae.nic.link', 'label' => 'SAE NIC: vincular', 'module' => 'nursing_sae', 'action' => 'nic.link', 'description' => 'Vincular prescrição SAE a intervenção NIC.'],
            ['name' => 'nursing_sae.nic.manage_catalog', 'label' => 'SAE NIC: gerenciar catálogo', 'module' => 'nursing_sae', 'action' => 'nic.manage_catalog', 'description' => 'Gerenciar catálogo NIC institucional.'],
            ['name' => 'nursing_checklists.view', 'label' => 'Checklists enfermagem: visualizar', 'module' => 'nursing_checklists', 'action' => 'view', 'description' => 'Visualizar templates, execuções, pendências e alertas de checklists de enfermagem.'],
            ['name' => 'nursing_checklists.run', 'label' => 'Checklists enfermagem: executar', 'module' => 'nursing_checklists', 'action' => 'run', 'description' => 'Iniciar e responder checklists assistenciais e operacionais.'],
            ['name' => 'nursing_checklists.complete', 'label' => 'Checklists enfermagem: concluir', 'module' => 'nursing_checklists', 'action' => 'complete', 'description' => 'Concluir checklist após validações obrigatórias e bloqueios.'],
            ['name' => 'nursing_checklists.sign', 'label' => 'Checklists enfermagem: assinar', 'module' => 'nursing_checklists', 'action' => 'sign', 'description' => 'Assinar checklist concluído com rastreabilidade profissional.'],
            ['name' => 'nursing_checklists.cancel', 'label' => 'Checklists enfermagem: cancelar', 'module' => 'nursing_checklists', 'action' => 'cancel', 'description' => 'Cancelar checklist pendente com justificativa auditável.'],
            ['name' => 'nursing_checklist_templates.view', 'label' => 'Templates checklist enfermagem: visualizar', 'module' => 'nursing_checklist_templates', 'action' => 'view', 'description' => 'Consultar catálogo institucional de templates de checklist.'],
            ['name' => 'nursing_checklist_templates.create', 'label' => 'Templates checklist enfermagem: criar', 'module' => 'nursing_checklist_templates', 'action' => 'create', 'description' => 'Criar templates assistenciais de checklist.'],
            ['name' => 'nursing_checklist_templates.update', 'label' => 'Templates checklist enfermagem: atualizar', 'module' => 'nursing_checklist_templates', 'action' => 'update', 'description' => 'Atualizar templates assistenciais de checklist.'],
            ['name' => 'nursing_checklist_templates.manage_items', 'label' => 'Templates checklist enfermagem: itens', 'module' => 'nursing_checklist_templates', 'action' => 'manage_items', 'description' => 'Gerenciar itens, obrigatoriedade e bloqueios dos templates.'],
            ['name' => 'dialysis_prescriptions.view', 'label' => 'Prescrição dialítica: visualizar', 'module' => 'dialysis_prescriptions', 'action' => 'view', 'description' => 'Visualizar prescrição dialítica e aplicações.'],
            ['name' => 'dialysis_prescriptions.create', 'label' => 'Prescrição dialítica: criar', 'module' => 'dialysis_prescriptions', 'action' => 'create', 'description' => 'Criar prescrição dialítica em rascunho.'],
            ['name' => 'dialysis_prescriptions.update', 'label' => 'Prescrição dialítica: atualizar', 'module' => 'dialysis_prescriptions', 'action' => 'update', 'description' => 'Atualizar rascunho de prescrição dialítica.'],
            ['name' => 'dialysis_prescriptions.finalize', 'label' => 'Prescrição dialítica: finalizar', 'module' => 'dialysis_prescriptions', 'action' => 'finalize', 'description' => 'Finalizar e ativar prescrição dialítica.'],
            ['name' => 'dialysis_prescriptions.cancel', 'label' => 'Prescrição dialítica: cancelar', 'module' => 'dialysis_prescriptions', 'action' => 'cancel', 'description' => 'Cancelar prescrição com justificativa.'],
            ['name' => 'dialysis_prescriptions.version', 'label' => 'Prescrição dialítica: versionar', 'module' => 'dialysis_prescriptions', 'action' => 'version', 'description' => 'Criar nova versão baseada na prescrição atual.'],
            ['name' => 'session_prescriptions.apply', 'label' => 'Prescrição na sessão: aplicar', 'module' => 'session_prescriptions', 'action' => 'apply', 'description' => 'Aplicar prescrição atual à sessão HD.'],
            ['name' => 'session_prescriptions.override', 'label' => 'Prescrição na sessão: override', 'module' => 'session_prescriptions', 'action' => 'override', 'description' => 'Aplicar ajuste justificado na prescrição da sessão.'],
            ['name' => 'hemodialysis_monitoring.view', 'label' => 'Monitoramento HD: visualizar', 'module' => 'hemodialysis_monitoring', 'action' => 'view', 'description' => 'Visualizar monitoramento near real-time de sessões HD.'],
            ['name' => 'hemodialysis_monitoring.board', 'label' => 'Monitoramento HD: board', 'module' => 'hemodialysis_monitoring', 'action' => 'board', 'description' => 'Acessar board vivo de salas e cadeiras.'],
            ['name' => 'hemodialysis_monitoring.create_measurement', 'label' => 'Monitoramento HD: lançar medição', 'module' => 'hemodialysis_monitoring', 'action' => 'create_measurement', 'description' => 'Registrar medição monitorada da sessão.'],
            ['name' => 'hemodialysis_monitoring.simulate', 'label' => 'Monitoramento HD: gerar amostra', 'module' => 'hemodialysis_monitoring', 'action' => 'simulate', 'description' => 'Gerar amostra operacional de monitoramento em ambiente autorizado.'],
            ['name' => 'hemodialysis_alerts.view', 'label' => 'Alertas HD: visualizar', 'module' => 'hemodialysis_alerts', 'action' => 'view', 'description' => 'Visualizar alertas clínicos e operacionais de monitoramento.'],
            ['name' => 'hemodialysis_alerts.acknowledge', 'label' => 'Alertas HD: reconhecer', 'module' => 'hemodialysis_alerts', 'action' => 'acknowledge', 'description' => 'Reconhecer alerta pendente.'],
            ['name' => 'hemodialysis_alerts.resolve', 'label' => 'Alertas HD: resolver', 'module' => 'hemodialysis_alerts', 'action' => 'resolve', 'description' => 'Resolver alerta com conduta.'],
            ['name' => 'hemodialysis_alerts.dismiss', 'label' => 'Alertas HD: descartar', 'module' => 'hemodialysis_alerts', 'action' => 'dismiss', 'description' => 'Descartar alerta quando aplicável.'],
            ['name' => 'billing.view', 'label' => 'Faturamento: visualizar', 'module' => 'billing', 'action' => 'view', 'description' => 'Consultar informacoes financeiras e faturamento.'],
            ['name' => 'billing.manage', 'label' => 'Faturamento: gerenciar', 'module' => 'billing', 'action' => 'manage', 'description' => 'Gerenciar faturamento SUS, convênios e TISS.'],
            ['name' => 'sus.view', 'label' => 'SUS: visualizar', 'module' => 'sus', 'action' => 'view', 'description' => 'Consultar faturamento SUS.'],
            ['name' => 'sus.dashboard', 'label' => 'SUS: dashboard', 'module' => 'sus', 'action' => 'dashboard', 'description' => 'Acessar indicadores SUS.'],
            ['name' => 'sus_competencies.view', 'label' => 'Competências SUS: visualizar', 'module' => 'sus', 'action' => 'competencies.view', 'description' => 'Consultar competências SUS.'],
            ['name' => 'sus_competencies.manage', 'label' => 'Competências SUS: gerenciar', 'module' => 'sus', 'action' => 'competencies.manage', 'description' => 'Abrir competências SUS.'],
            ['name' => 'sus_competencies.close', 'label' => 'Competências SUS: fechar', 'module' => 'sus', 'action' => 'competencies.close', 'description' => 'Fechar competências SUS.'],
            ['name' => 'sus_apacs.view', 'label' => 'APAC: visualizar', 'module' => 'sus', 'action' => 'apacs.view', 'description' => 'Consultar APACs.'],
            ['name' => 'sus_apacs.create', 'label' => 'APAC: criar', 'module' => 'sus', 'action' => 'apacs.create', 'description' => 'Criar APACs.'],
            ['name' => 'sus_apacs.update', 'label' => 'APAC: atualizar', 'module' => 'sus', 'action' => 'apacs.update', 'description' => 'Atualizar APACs e vincular produção.'],
            ['name' => 'sus_bpas.view', 'label' => 'BPA: visualizar', 'module' => 'sus', 'action' => 'bpas.view', 'description' => 'Consultar BPA consolidado.'],
            ['name' => 'sus_billings.view', 'label' => 'Faturamento SUS: visualizar', 'module' => 'sus', 'action' => 'billings.view', 'description' => 'Consultar faturamentos SUS.'],
            ['name' => 'sus_billings.generate', 'label' => 'Faturamento SUS: gerar', 'module' => 'sus', 'action' => 'billings.generate', 'description' => 'Gerar faturamento SUS.'],
            ['name' => 'sus_billings.validate', 'label' => 'Faturamento SUS: validar', 'module' => 'sus', 'action' => 'billings.validate', 'description' => 'Validar produção SUS.'],
            ['name' => 'sus_billings.export', 'label' => 'Faturamento SUS: exportar', 'module' => 'sus', 'action' => 'billings.export', 'description' => 'Exportar arquivo de faturamento SUS.'],
            ['name' => 'sus_glosses.view', 'label' => 'Glosas SUS: visualizar', 'module' => 'sus', 'action' => 'glosses.view', 'description' => 'Consultar glosas SUS.'],
            ['name' => 'sus_glosses.resolve', 'label' => 'Glosas SUS: resolver', 'module' => 'sus', 'action' => 'glosses.resolve', 'description' => 'Resolver glosas SUS com auditoria.'],
            ['name' => 'insurance_billing.view', 'label' => 'Convênios TISS: visualizar', 'module' => 'insurance_billing', 'action' => 'view', 'description' => 'Consultar faturamento de convênios.'], ['name' => 'insurance_billing.dashboard', 'label' => 'Convênios TISS: dashboard', 'module' => 'insurance_billing', 'action' => 'dashboard', 'description' => 'Acessar métricas de convênios.'], ['name' => 'insurance_billing_batches.view', 'label' => 'Lotes TISS: visualizar', 'module' => 'insurance_billing', 'action' => 'batches.view', 'description' => 'Consultar lotes.'], ['name' => 'insurance_billing_batches.create', 'label' => 'Lotes TISS: criar', 'module' => 'insurance_billing', 'action' => 'batches.create', 'description' => 'Criar lotes.'], ['name' => 'insurance_billing_batches.validate', 'label' => 'Lotes TISS: validar', 'module' => 'insurance_billing', 'action' => 'batches.validate', 'description' => 'Validar lotes.'], ['name' => 'insurance_billing_batches.export', 'label' => 'Lotes TISS: exportar', 'module' => 'insurance_billing', 'action' => 'batches.export', 'description' => 'Gerar arquivo TISS.'], ['name' => 'insurance_billing_batches.close', 'label' => 'Lotes TISS: fechar', 'module' => 'insurance_billing', 'action' => 'batches.close', 'description' => 'Fechar lotes.'], ['name' => 'insurance_billing_guides.view', 'label' => 'Guias TISS: visualizar', 'module' => 'insurance_billing', 'action' => 'guides.view', 'description' => 'Consultar guias.'], ['name' => 'insurance_billing_guides.create', 'label' => 'Guias TISS: criar', 'module' => 'insurance_billing', 'action' => 'guides.create', 'description' => 'Criar guias.'], ['name' => 'insurance_billing_guides.validate', 'label' => 'Guias TISS: validar', 'module' => 'insurance_billing', 'action' => 'guides.validate', 'description' => 'Validar guias.'], ['name' => 'insurance_billing_exports.view', 'label' => 'Exportações TISS: visualizar', 'module' => 'insurance_billing', 'action' => 'exports.view', 'description' => 'Consultar exportações.'], ['name' => 'insurance_billing_glosses.view', 'label' => 'Glosas convênio: visualizar', 'module' => 'insurance_billing', 'action' => 'glosses.view', 'description' => 'Consultar glosas.'], ['name' => 'insurance_billing_glosses.appeal', 'label' => 'Glosas convênio: recorrer', 'module' => 'insurance_billing', 'action' => 'glosses.appeal', 'description' => 'Criar recurso de glosa.'], ['name' => 'tiss_versions.view', 'label' => 'Versões TISS: visualizar', 'module' => 'insurance_billing', 'action' => 'versions.view', 'description' => 'Consultar versões TISS.'],
            ['name' => 'insurance_billing_batches.submit', 'label' => 'Lotes TISS: enviar', 'module' => 'insurance_billing', 'action' => 'batches.submit', 'description' => 'Marcar lote como enviado.'],
            ['name' => 'insurance_billing_batches.cancel', 'label' => 'Lotes TISS: cancelar', 'module' => 'insurance_billing', 'action' => 'batches.cancel', 'description' => 'Cancelar lote.'],
            ['name' => 'insurance_billing_guides.update', 'label' => 'Guias TISS: atualizar', 'module' => 'insurance_billing', 'action' => 'guides.update', 'description' => 'Atualizar guias em rascunho.'],
            ['name' => 'insurance_billing_guides.cancel', 'label' => 'Guias TISS: cancelar', 'module' => 'insurance_billing', 'action' => 'guides.cancel', 'description' => 'Cancelar guias.'],
            ['name' => 'insurance_billing_exports.download', 'label' => 'Exportações TISS: baixar', 'module' => 'insurance_billing', 'action' => 'exports.download', 'description' => 'Baixar arquivo TISS autorizado.'],
            ['name' => 'insurance_billing_glosses.resolve', 'label' => 'Glosas convênio: resolver', 'module' => 'insurance_billing', 'action' => 'glosses.resolve', 'description' => 'Resolver glosas com rastreabilidade.'],
            ['name' => 'tiss_versions.manage', 'label' => 'Versões TISS: gerenciar', 'module' => 'insurance_billing', 'action' => 'versions.manage', 'description' => 'Gerenciar versões TISS internas.'],
            ['name' => 'insurance_providers.view', 'label' => 'Operadoras: visualizar', 'module' => 'insurance_providers', 'action' => 'view', 'description' => 'Consultar operadoras e convênios.'],
            ['name' => 'insurance_providers.create', 'label' => 'Operadoras: criar', 'module' => 'insurance_providers', 'action' => 'create', 'description' => 'Cadastrar operadoras.'],
            ['name' => 'insurance_providers.update', 'label' => 'Operadoras: atualizar', 'module' => 'insurance_providers', 'action' => 'update', 'description' => 'Atualizar operadoras.'],
            ['name' => 'insurance_providers.delete', 'label' => 'Operadoras: excluir', 'module' => 'insurance_providers', 'action' => 'delete', 'description' => 'Excluir operadoras quando permitido.'],
            ['name' => 'insurance_plans.view', 'label' => 'Planos: visualizar', 'module' => 'insurance_plans', 'action' => 'view', 'description' => 'Consultar planos assistenciais.'],
            ['name' => 'insurance_plans.create', 'label' => 'Planos: criar', 'module' => 'insurance_plans', 'action' => 'create', 'description' => 'Cadastrar planos.'],
            ['name' => 'insurance_plans.update', 'label' => 'Planos: atualizar', 'module' => 'insurance_plans', 'action' => 'update', 'description' => 'Atualizar planos.'],
            ['name' => 'insurance_plans.delete', 'label' => 'Planos: excluir', 'module' => 'insurance_plans', 'action' => 'delete', 'description' => 'Excluir planos quando permitido.'],
            ['name' => 'patient_insurances.view', 'label' => 'Convênios do paciente: visualizar', 'module' => 'patient_insurances', 'action' => 'view', 'description' => 'Consultar cobertura assistencial do paciente.'],
            ['name' => 'patient_insurances.create', 'label' => 'Convênios do paciente: criar', 'module' => 'patient_insurances', 'action' => 'create', 'description' => 'Vincular convênio ao paciente.'],
            ['name' => 'patient_insurances.update', 'label' => 'Convênios do paciente: atualizar', 'module' => 'patient_insurances', 'action' => 'update', 'description' => 'Atualizar vínculo paciente-convênio.'],
            ['name' => 'patient_insurances.activate', 'label' => 'Convênios do paciente: ativar', 'module' => 'patient_insurances', 'action' => 'activate', 'description' => 'Ativar cobertura do paciente.'],
            ['name' => 'patient_insurances.deactivate', 'label' => 'Convênios do paciente: desativar', 'module' => 'patient_insurances', 'action' => 'deactivate', 'description' => 'Desativar cobertura do paciente.'],
            ['name' => 'coverage.validate', 'label' => 'Cobertura: validar', 'module' => 'coverage', 'action' => 'validate', 'description' => 'Validar elegibilidade e cobertura.'],
            ['name' => 'inventory.view', 'label' => 'Estoque: visualizar', 'module' => 'inventory', 'action' => 'view', 'description' => 'Consultar estoque, farmacia e insumos.'],
            ['name' => 'inventory.manage', 'label' => 'Estoque: gerenciar', 'module' => 'inventory', 'action' => 'manage', 'description' => 'Gerenciar estoque, farmacia e criticidade de insumos.'],
            ['name' => 'inventory.dashboard', 'label' => 'Estoque: dashboard', 'module' => 'inventory', 'action' => 'dashboard', 'description' => 'Acessar indicadores executivos do estoque.'],
            ['name' => 'inventory_items.view', 'label' => 'Estoque itens: visualizar', 'module' => 'inventory', 'action' => 'items.view', 'description' => 'Visualizar itens de estoque.'],
            ['name' => 'inventory_items.create', 'label' => 'Estoque itens: criar', 'module' => 'inventory', 'action' => 'items.create', 'description' => 'Cadastrar itens de estoque.'],
            ['name' => 'inventory_items.update', 'label' => 'Estoque itens: atualizar', 'module' => 'inventory', 'action' => 'items.update', 'description' => 'Atualizar itens de estoque.'],
            ['name' => 'inventory_batches.view', 'label' => 'Estoque lotes: visualizar', 'module' => 'inventory', 'action' => 'batches.view', 'description' => 'Visualizar lotes e validade.'],
            ['name' => 'inventory_batches.create', 'label' => 'Estoque lotes: criar', 'module' => 'inventory', 'action' => 'batches.create', 'description' => 'Cadastrar lotes.'],
            ['name' => 'inventory_batches.update', 'label' => 'Estoque lotes: atualizar', 'module' => 'inventory', 'action' => 'batches.update', 'description' => 'Atualizar lotes.'],
            ['name' => 'inventory_movements.view', 'label' => 'Estoque movimentos: visualizar', 'module' => 'inventory', 'action' => 'movements.view', 'description' => 'Visualizar movimentações.'],
            ['name' => 'inventory_movements.entry', 'label' => 'Estoque movimentos: entrada', 'module' => 'inventory', 'action' => 'movements.entry', 'description' => 'Registrar entradas.'],
            ['name' => 'inventory_movements.exit', 'label' => 'Estoque movimentos: saída/consumo', 'module' => 'inventory', 'action' => 'movements.exit', 'description' => 'Registrar saídas e consumo.'],
            ['name' => 'inventory_movements.adjust', 'label' => 'Estoque movimentos: ajuste', 'module' => 'inventory', 'action' => 'movements.adjust', 'description' => 'Registrar ajustes de inventário.'],
            ['name' => 'inventory_transfers.view', 'label' => 'Estoque transferências: visualizar', 'module' => 'inventory', 'action' => 'transfers.view', 'description' => 'Visualizar transferências.'],
            ['name' => 'inventory_transfers.request', 'label' => 'Estoque transferências: solicitar', 'module' => 'inventory', 'action' => 'transfers.request', 'description' => 'Solicitar transferências.'],
            ['name' => 'inventory_transfers.approve', 'label' => 'Estoque transferências: aprovar', 'module' => 'inventory', 'action' => 'transfers.approve', 'description' => 'Aprovar transferências.'],
            ['name' => 'inventory_transfers.complete', 'label' => 'Estoque transferências: concluir', 'module' => 'inventory', 'action' => 'transfers.complete', 'description' => 'Concluir transferências.'],
            ['name' => 'inventory_counts.view', 'label' => 'Estoque inventário: visualizar', 'module' => 'inventory', 'action' => 'counts.view', 'description' => 'Visualizar contagens.'],
            ['name' => 'inventory_counts.create', 'label' => 'Estoque inventário: criar', 'module' => 'inventory', 'action' => 'counts.create', 'description' => 'Registrar contagens.'],
            ['name' => 'inventory_counts.adjust', 'label' => 'Estoque inventário: ajustar', 'module' => 'inventory', 'action' => 'counts.adjust', 'description' => 'Ajustar divergências.'],
            ['name' => 'inventory_alerts.view', 'label' => 'Estoque alertas: visualizar', 'module' => 'inventory', 'action' => 'alerts.view', 'description' => 'Visualizar alertas de estoque.'],
            ['name' => 'inventory_controlled_items.manage', 'label' => 'Estoque controlados: gerenciar', 'module' => 'inventory', 'action' => 'controlled.manage', 'description' => 'Gerenciar medicamentos controlados e custos sensíveis.'],
            ['name' => 'inventory_traceability.view', 'label' => 'Estoque rastreabilidade: visualizar', 'module' => 'inventory', 'action' => 'traceability.view', 'description' => 'Visualizar rastreabilidade sanitária por lote.'],
            ['name' => 'inventory_traceability.reports', 'label' => 'Estoque rastreabilidade: relatórios', 'module' => 'inventory', 'action' => 'traceability.reports', 'description' => 'Gerar relatórios sanitários e de recall.'],
            ['name' => 'inventory_traceability.patient_exposure', 'label' => 'Estoque rastreabilidade: exposição de pacientes', 'module' => 'inventory', 'action' => 'traceability.patient_exposure', 'description' => 'Consultar pacientes e sessões expostos a lote.'],
            ['name' => 'inventory_recalls.view', 'label' => 'Estoque recalls: visualizar', 'module' => 'inventory', 'action' => 'recalls.view', 'description' => 'Visualizar recalls, bloqueios e desvios de qualidade.'],
            ['name' => 'inventory_recalls.create', 'label' => 'Estoque recalls: criar', 'module' => 'inventory', 'action' => 'recalls.create', 'description' => 'Abrir recall ou alerta sanitário interno.'],
            ['name' => 'inventory_recalls.update', 'label' => 'Estoque recalls: atualizar', 'module' => 'inventory', 'action' => 'recalls.update', 'description' => 'Atualizar recall e seus lotes afetados.'],
            ['name' => 'inventory_recalls.close', 'label' => 'Estoque recalls: encerrar', 'module' => 'inventory', 'action' => 'recalls.close', 'description' => 'Encerrar recall com justificativa auditada.'],
            ['name' => 'inventory_recalls.quarantine', 'label' => 'Estoque recalls: quarentena', 'module' => 'inventory', 'action' => 'recalls.quarantine', 'description' => 'Colocar lote afetado em quarentena.'],
            ['name' => 'inventory_recalls.dispose', 'label' => 'Estoque recalls: descarte', 'module' => 'inventory', 'action' => 'recalls.dispose', 'description' => 'Descartar lote afetado por recall.'],
            ['name' => 'inventory_recalls.release', 'label' => 'Estoque recalls: liberar', 'module' => 'inventory', 'action' => 'recalls.release', 'description' => 'Liberar lote previamente bloqueado.'],
            ['name' => 'inventory_safety.view', 'label' => 'Estoque safety: visualizar', 'module' => 'inventory', 'action' => 'safety.view', 'description' => 'Visualizar controle sanitário de validade, recall, bloqueios e descartes.'],
            ['name' => 'inventory_safety.manage', 'label' => 'Estoque safety: gerenciar', 'module' => 'inventory', 'action' => 'safety.manage', 'description' => 'Gerenciar workflows sanitários do estoque.'],
            ['name' => 'inventory_safety.block', 'label' => 'Estoque safety: bloquear', 'module' => 'inventory', 'action' => 'safety.block', 'description' => 'Bloquear lote por segurança sanitária.'],
            ['name' => 'inventory_safety.release', 'label' => 'Estoque safety: liberar', 'module' => 'inventory', 'action' => 'safety.release', 'description' => 'Liberar lote bloqueado com justificativa elevada.'],
            ['name' => 'inventory_safety.dispose', 'label' => 'Estoque safety: descartar', 'module' => 'inventory', 'action' => 'safety.dispose', 'description' => 'Descartar lote e gerar movimento rastreável.'],
            ['name' => 'inventory_expiration_alerts.view', 'label' => 'Validade: visualizar alertas', 'module' => 'inventory', 'action' => 'expiration_alerts.view', 'description' => 'Visualizar alertas de validade e vencimento.'],
            ['name' => 'inventory_expiration_alerts.resolve', 'label' => 'Validade: resolver alertas', 'module' => 'inventory', 'action' => 'expiration_alerts.resolve', 'description' => 'Reconhecer e resolver alertas de validade.'],
            ['name' => 'inventory_recall_alerts.view', 'label' => 'Recall: visualizar alertas', 'module' => 'inventory', 'action' => 'recall_alerts.view', 'description' => 'Visualizar alertas operacionais de recall.'],
            ['name' => 'inventory_recall_alerts.resolve', 'label' => 'Recall: resolver alertas', 'module' => 'inventory', 'action' => 'recall_alerts.resolve', 'description' => 'Resolver alertas de recall com auditoria.'],
            ['name' => 'inventory_recall_alerts.patient_exposure', 'label' => 'Recall: exposição de pacientes', 'module' => 'inventory', 'action' => 'recall_alerts.patient_exposure', 'description' => 'Consultar pacientes e sessões impactados por recall.'],
            ['name' => 'patient_consumptions.view', 'label' => 'Consumo paciente: visualizar', 'module' => 'patient_consumptions', 'action' => 'view', 'description' => 'Visualizar consumos por paciente, sessão e lote.'],
            ['name' => 'patient_consumptions.create', 'label' => 'Consumo paciente: criar', 'module' => 'patient_consumptions', 'action' => 'create', 'description' => 'Preparar consumo clínico com validação de estoque.'],
            ['name' => 'patient_consumptions.update', 'label' => 'Consumo paciente: atualizar', 'module' => 'patient_consumptions', 'action' => 'update', 'description' => 'Atualizar consumo antes da confirmação.'],
            ['name' => 'patient_consumptions.confirm', 'label' => 'Consumo paciente: confirmar', 'module' => 'patient_consumptions', 'action' => 'confirm', 'description' => 'Confirmar consumo e gerar baixa de estoque.'],
            ['name' => 'patient_consumptions.cancel', 'label' => 'Consumo paciente: cancelar', 'module' => 'patient_consumptions', 'action' => 'cancel', 'description' => 'Cancelar consumo com reversão controlada.'],
            ['name' => 'patient_consumption_protocols.view', 'label' => 'Protocolos de consumo: visualizar', 'module' => 'patient_consumptions', 'action' => 'protocols.view', 'description' => 'Visualizar protocolos de consumo clínico.'],
            ['name' => 'patient_consumption_protocols.manage', 'label' => 'Protocolos de consumo: gerenciar', 'module' => 'patient_consumptions', 'action' => 'protocols.manage', 'description' => 'Gerenciar protocolos de consumo sem baixa automática.'],
            ['name' => 'patient_consumptions.return', 'label' => 'Consumo paciente: devolução', 'module' => 'patient_consumptions', 'action' => 'return', 'description' => 'Registrar devolução parcial ou total de consumo.'],
            ['name' => 'patient_consumptions.waste', 'label' => 'Consumo paciente: perda', 'module' => 'patient_consumptions', 'action' => 'waste', 'description' => 'Registrar perda com justificativa e rastreabilidade.'],
            ['name' => 'patient_consumptions.dashboard', 'label' => 'Consumo paciente: dashboard', 'module' => 'patient_consumptions', 'action' => 'dashboard', 'description' => 'Acessar indicadores reais de consumo por paciente e sessão.'],
            ['name' => 'purchases.view', 'label' => 'Compras: visualizar', 'module' => 'purchases', 'action' => 'view', 'description' => 'Consultar compras, fornecedores e recebimentos.'],
            ['name' => 'purchases.dashboard', 'label' => 'Compras: dashboard', 'module' => 'purchases', 'action' => 'dashboard', 'description' => 'Acessar indicadores executivos de compras.'],
            ['name' => 'purchase_orders.view', 'label' => 'Pedidos de compra: visualizar', 'module' => 'purchases', 'action' => 'orders.view', 'description' => 'Visualizar pedidos de compra.'],
            ['name' => 'purchase_orders.create', 'label' => 'Pedidos de compra: criar', 'module' => 'purchases', 'action' => 'orders.create', 'description' => 'Criar pedidos de compra.'],
            ['name' => 'purchase_orders.update', 'label' => 'Pedidos de compra: atualizar', 'module' => 'purchases', 'action' => 'orders.update', 'description' => 'Atualizar pedidos ainda editáveis.'],
            ['name' => 'purchase_orders.submit_approval', 'label' => 'Pedidos de compra: enviar aprovação', 'module' => 'purchases', 'action' => 'orders.submit_approval', 'description' => 'Enviar pedido para aprovação.'],
            ['name' => 'purchase_orders.approve', 'label' => 'Pedidos de compra: aprovar', 'module' => 'purchases', 'action' => 'orders.approve', 'description' => 'Aprovar pedidos de compra.'],
            ['name' => 'purchase_orders.cancel', 'label' => 'Pedidos de compra: cancelar', 'module' => 'purchases', 'action' => 'orders.cancel', 'description' => 'Cancelar pedidos antes do recebimento.'],
            ['name' => 'purchase_orders.close', 'label' => 'Pedidos de compra: encerrar', 'module' => 'purchases', 'action' => 'orders.close', 'description' => 'Encerrar pedidos concluídos.'],
            ['name' => 'purchase_receipts.view', 'label' => 'Recebimentos de compra: visualizar', 'module' => 'purchases', 'action' => 'receipts.view', 'description' => 'Visualizar recebimentos de compra.'],
            ['name' => 'purchase_receipts.create', 'label' => 'Recebimentos de compra: criar', 'module' => 'purchases', 'action' => 'receipts.create', 'description' => 'Registrar recebimentos de compra.'],
            ['name' => 'purchase_receipts.post', 'label' => 'Recebimentos de compra: lançar', 'module' => 'purchases', 'action' => 'receipts.post', 'description' => 'Lançar recebimentos e divergências autorizadas.'],
            ['name' => 'purchase_receipts.cancel', 'label' => 'Recebimentos de compra: cancelar', 'module' => 'purchases', 'action' => 'receipts.cancel', 'description' => 'Cancelar recebimentos via processo controlado.'],
            ['name' => 'supplier_qualifications.view', 'label' => 'Qualificação fornecedor: visualizar', 'module' => 'purchases', 'action' => 'supplier_qualifications.view', 'description' => 'Visualizar qualificação e risco de fornecedores.'],
            ['name' => 'supplier_qualifications.manage', 'label' => 'Qualificação fornecedor: gerenciar', 'module' => 'purchases', 'action' => 'supplier_qualifications.manage', 'description' => 'Gerenciar qualificação, risco e suspensão de fornecedores.'],
            ['name' => 'purchase_suggestions.view', 'label' => 'Sugestões de compra: visualizar', 'module' => 'purchases', 'action' => 'suggestions.view', 'description' => 'Visualizar sugestões de compra por estoque mínimo e consumo.'],
            ['name' => 'compliance.view', 'label' => 'Compliance: visualizar', 'module' => 'compliance', 'action' => 'view', 'description' => 'Acessar governança, LGPD e conformidade.'],
            ['name' => 'compliance.manage', 'label' => 'Compliance: gerenciar', 'module' => 'compliance', 'action' => 'manage', 'description' => 'Gerenciar controles de conformidade e riscos.'],
            ['name' => 'analytics.view', 'label' => 'Indicadores: visualizar', 'module' => 'analytics', 'action' => 'view', 'description' => 'Acessar indicadores executivos e assistenciais.'],
            ['name' => 'settings.manage', 'label' => 'Configuracoes: gerenciar', 'module' => 'settings', 'action' => 'manage', 'description' => 'Gerenciar configuracoes corporativas do sistema.'],
            ['name' => 'permissions.manage', 'label' => 'Permissoes: gerenciar', 'module' => 'permissions', 'action' => 'manage', 'description' => 'Visualizar e administrar a matriz RBAC.'],
            ['name' => 'security.view', 'label' => 'Segurança: visualizar', 'module' => 'security', 'action' => 'view', 'description' => 'Acessar painel de segurança administrativa.'],
            ['name' => 'security.manage', 'label' => 'Segurança: gerenciar', 'module' => 'security', 'action' => 'manage', 'description' => 'Executar configurações e operações sensíveis de segurança.'],
            ['name' => 'sessions.view', 'label' => 'Sessões: visualizar', 'module' => 'sessions', 'action' => 'view', 'description' => 'Consultar sessões administrativas ativas.'],
            ['name' => 'sessions.manage', 'label' => 'Sessões: gerenciar', 'module' => 'sessions', 'action' => 'manage', 'description' => 'Gerenciar sessões ativas e acesso operacional.'],
            ['name' => 'master.protect', 'label' => 'Master: proteger', 'module' => 'master', 'action' => 'protect', 'description' => 'Executar operacoes protegidas envolvendo usuarios master.'],
            ['name' => 'audit.view', 'label' => 'Auditoria: visualizar', 'module' => 'audit', 'action' => 'view', 'description' => 'Consultar trilhas de auditoria e eventos críticos.'],
            ['name' => 'audit.export', 'label' => 'Auditoria: exportar', 'module' => 'audit', 'action' => 'export', 'description' => 'Exportar trilhas de auditoria em CSV.'],
            ['name' => 'audit.manage', 'label' => 'Auditoria: gerenciar', 'module' => 'audit', 'action' => 'manage', 'description' => 'Gerenciar retenção e governança de auditoria.'],
            ['name' => 'digital_signatures.view', 'label' => 'Assinaturas digitais: visualizar', 'module' => 'digital_signatures', 'action' => 'view', 'description' => 'Visualizar solicitações e evidências de assinatura digital.'],
            ['name' => 'digital_signatures.prepare', 'label' => 'Assinaturas digitais: preparar', 'module' => 'digital_signatures', 'action' => 'prepare', 'description' => 'Preparar registro clínico para assinatura digital.'],
            ['name' => 'digital_signatures.sign', 'label' => 'Assinaturas digitais: assinar', 'module' => 'digital_signatures', 'action' => 'sign', 'description' => 'Assinar registros com driver de assinatura.'],
            ['name' => 'digital_signatures.reject', 'label' => 'Assinaturas digitais: rejeitar', 'module' => 'digital_signatures', 'action' => 'reject', 'description' => 'Rejeitar solicitação de assinatura com justificativa.'],
            ['name' => 'digital_signatures.cancel', 'label' => 'Assinaturas digitais: cancelar', 'module' => 'digital_signatures', 'action' => 'cancel', 'description' => 'Cancelar solicitação de assinatura pendente.'],
            ['name' => 'signed_documents.view', 'label' => 'Documentos assinados: visualizar', 'module' => 'signed_documents', 'action' => 'view', 'description' => 'Visualizar documentos e manifestos assinados.'],
            ['name' => 'signed_documents.download', 'label' => 'Documentos assinados: baixar', 'module' => 'signed_documents', 'action' => 'download', 'description' => 'Baixar documento assinado e manifesto por controller autorizado.'],
            ['name' => 'signed_documents.validate', 'label' => 'Documentos assinados: validar', 'module' => 'signed_documents', 'action' => 'validate', 'description' => 'Validar integridade do documento assinado.'],
            ['name' => 'compliance.audit.view', 'label' => 'Compliance: visualizar auditoria', 'module' => 'compliance', 'action' => 'audit.view', 'description' => 'Consultar auditoria LGPD e rastreabilidade profunda.'],
            ['name' => 'compliance.audit.export', 'label' => 'Compliance: exportar auditoria', 'module' => 'compliance', 'action' => 'audit.export', 'description' => 'Exportar trilhas de auditoria LGPD.'],
            ['name' => 'compliance.dashboard.view', 'label' => 'Compliance: dashboard', 'module' => 'compliance', 'action' => 'dashboard.view', 'description' => 'Acessar dashboard de compliance.'],
            ['name' => 'notifications.view', 'label' => 'Notificações: visualizar', 'module' => 'notifications', 'action' => 'view', 'description' => 'Acessar a central de notificações internas.'],
            ['name' => 'notifications.manage', 'label' => 'Notificações: gerenciar', 'module' => 'notifications', 'action' => 'manage', 'description' => 'Gerenciar fluxos administrativos de notificações.'],
            ['name' => 'notifications.send', 'label' => 'Notificações: enviar', 'module' => 'notifications', 'action' => 'send', 'description' => 'Enviar notificações administrativas direcionadas.'],
            ['name' => 'notifications.preferences.update', 'label' => 'Notificações: preferências', 'module' => 'notifications', 'action' => 'preferences.update', 'description' => 'Atualizar preferências próprias de notificação.'],
            ['name' => 'notifications.broadcast', 'label' => 'Notificações: broadcast', 'module' => 'notifications', 'action' => 'broadcast', 'description' => 'Enviar comunicações administrativas amplas.'],
            ['name' => 'notifications.security.view', 'label' => 'Notificações: segurança', 'module' => 'notifications', 'action' => 'security.view', 'description' => 'Visualizar alertas sensíveis de segurança.'],
            ['name' => 'notifications.clinical.view', 'label' => 'Notificações: clínico', 'module' => 'notifications', 'action' => 'clinical.view', 'description' => 'Visualizar alertas clínicos preparatórios.'],
            ['name' => 'scheduling_rules.view', 'label' => 'Motor de agenda: visualizar regras', 'module' => 'scheduling', 'action' => 'rules.view', 'description' => 'Visualizar regras ativas do motor inteligente de agendamentos.'],
            ['name' => 'scheduling_rules.manage', 'label' => 'Motor de agenda: gerenciar regras', 'module' => 'scheduling', 'action' => 'rules.manage', 'description' => 'Criar e alterar regras determinísticas de agendamento.'],
            ['name' => 'scheduling_conflicts.view', 'label' => 'Motor de agenda: visualizar conflitos', 'module' => 'scheduling', 'action' => 'conflicts.view', 'description' => 'Visualizar conflitos de agendamento e bloqueios operacionais.'],
            ['name' => 'scheduling_conflicts.resolve', 'label' => 'Motor de agenda: resolver conflitos', 'module' => 'scheduling', 'action' => 'conflicts.resolve', 'description' => 'Resolver ou ignorar conflitos de agendamento com justificativa.'],
            ['name' => 'scheduling_conflicts.override', 'label' => 'Motor de agenda: sobrescrever conflitos', 'module' => 'scheduling', 'action' => 'conflicts.override', 'description' => 'Autorizar override auditado de conflitos bloqueantes.'],
            ['name' => 'scheduling_suggestions.view', 'label' => 'Motor de agenda: visualizar sugestões', 'module' => 'scheduling', 'action' => 'suggestions.view', 'description' => 'Visualizar sugestões alternativas geradas pelo motor.'],
            ['name' => 'scheduling_suggestions.accept', 'label' => 'Motor de agenda: aceitar sugestões', 'module' => 'scheduling', 'action' => 'suggestions.accept', 'description' => 'Aceitar sugestões de horário ou recurso.'],
            ['name' => 'scheduling_suggestions.reject', 'label' => 'Motor de agenda: rejeitar sugestões', 'module' => 'scheduling', 'action' => 'suggestions.reject', 'description' => 'Rejeitar sugestões de horário ou recurso.'],
            ['name' => 'scheduling_engine.evaluate', 'label' => 'Motor de agenda: avaliar', 'module' => 'scheduling', 'action' => 'engine.evaluate', 'description' => 'Executar o motor de regras manualmente ou por integrações.'],
            ['name' => 'operations_realtime_panel.view', 'label' => 'Operações: visualizar painel real-time', 'module' => 'operations_realtime_panel', 'action' => 'view', 'description' => 'Acessar o painel operacional central em tempo real.'],
            ['name' => 'operations_realtime_panel.live_data', 'label' => 'Operações: dados vivos', 'module' => 'operations_realtime_panel', 'action' => 'live_data', 'description' => 'Consumir dados JSON por polling do painel operacional.'],
            ['name' => 'operations_realtime_panel.alerts', 'label' => 'Operações: alertas', 'module' => 'operations_realtime_panel', 'action' => 'alerts', 'description' => 'Visualizar alertas agregados da operação.'],
            ['name' => 'operations_realtime_panel.unit_snapshot', 'label' => 'Operações: snapshot da unidade', 'module' => 'operations_realtime_panel', 'action' => 'unit_snapshot', 'description' => 'Consultar snapshot auditado de ocupação e recursos por unidade.'],
            ['name' => 'operations_realtime_panel.flow', 'label' => 'Operações: fluxo assistencial', 'module' => 'operations_realtime_panel', 'action' => 'flow', 'description' => 'Visualizar fluxo operacional, atrasos e pendências.'],
            ['name' => 'pharmacy.view', 'label' => 'Farmácia clínica: visualizar', 'module' => 'pharmacy', 'action' => 'view', 'description' => 'Acessar farmácia clínica integrada.'],
            ['name' => 'pharmacy.dashboard', 'label' => 'Farmácia clínica: dashboard', 'module' => 'pharmacy', 'action' => 'dashboard', 'description' => 'Acessar indicadores farmacêuticos.'],
            ['name' => 'pharmacy_reviews.view', 'label' => 'Revisões farmacêuticas: visualizar', 'module' => 'pharmacy', 'action' => 'reviews.view', 'description' => 'Visualizar fila de revisão farmacêutica.'],
            ['name' => 'pharmacy_reviews.approve', 'label' => 'Revisões farmacêuticas: aprovar', 'module' => 'pharmacy', 'action' => 'reviews.approve', 'description' => 'Aprovar prescrição para dispensação.'],
            ['name' => 'pharmacy_reviews.reject', 'label' => 'Revisões farmacêuticas: rejeitar', 'module' => 'pharmacy', 'action' => 'reviews.reject', 'description' => 'Rejeitar revisão farmacêutica.'],
            ['name' => 'pharmacy_dispensations.view', 'label' => 'Dispensações: visualizar', 'module' => 'pharmacy', 'action' => 'dispensations.view', 'description' => 'Visualizar dispensações farmacêuticas.'],
            ['name' => 'pharmacy_dispensations.create', 'label' => 'Dispensações: criar', 'module' => 'pharmacy', 'action' => 'dispensations.create', 'description' => 'Criar dispensação.'],
            ['name' => 'pharmacy_dispensations.separate', 'label' => 'Dispensações: separar', 'module' => 'pharmacy', 'action' => 'dispensations.separate', 'description' => 'Separar medicamentos por lote.'],
            ['name' => 'pharmacy_dispensations.dispense', 'label' => 'Dispensações: dispensar', 'module' => 'pharmacy', 'action' => 'dispensations.dispense', 'description' => 'Dispensar medicamentos e baixar estoque.'],
            ['name' => 'pharmacy_dispensations.deliver', 'label' => 'Dispensações: entregar', 'module' => 'pharmacy', 'action' => 'dispensations.deliver', 'description' => 'Entregar dispensação ao paciente ou equipe.'],
            ['name' => 'pharmacy_dispensations.cancel', 'label' => 'Dispensações: cancelar', 'module' => 'pharmacy', 'action' => 'dispensations.cancel', 'description' => 'Cancelar dispensação.'],
            ['name' => 'pharmacy_interventions.view', 'label' => 'Intervenções farmacêuticas: visualizar', 'module' => 'pharmacy', 'action' => 'interventions.view', 'description' => 'Visualizar intervenções farmacêuticas.'],
            ['name' => 'pharmacy_interventions.create', 'label' => 'Intervenções farmacêuticas: criar', 'module' => 'pharmacy', 'action' => 'interventions.create', 'description' => 'Criar intervenção farmacêutica.'],
            ['name' => 'pharmacy_interventions.resolve', 'label' => 'Intervenções farmacêuticas: resolver', 'module' => 'pharmacy', 'action' => 'interventions.resolve', 'description' => 'Resolver intervenção farmacêutica.'],
            ['name' => 'medication_reconciliations.view', 'label' => 'Conciliações medicamentosas: visualizar', 'module' => 'pharmacy', 'action' => 'reconciliations.view', 'description' => 'Visualizar conciliações medicamentosas.'],
            ['name' => 'medication_reconciliations.create', 'label' => 'Conciliações medicamentosas: criar', 'module' => 'pharmacy', 'action' => 'reconciliations.create', 'description' => 'Criar conciliação medicamentosa.'],
            ['name' => 'medication_reconciliations.update', 'label' => 'Conciliações medicamentosas: atualizar', 'module' => 'pharmacy', 'action' => 'reconciliations.update', 'description' => 'Atualizar conciliação medicamentosa.'],
            ['name' => 'medication_reconciliations.complete', 'label' => 'Conciliações medicamentosas: concluir', 'module' => 'pharmacy', 'action' => 'reconciliations.complete', 'description' => 'Concluir conciliação medicamentosa.'],
            ['name' => 'financial.view', 'label' => 'Financeiro: visualizar', 'module' => 'financial', 'action' => 'view', 'description' => 'Visualizar operação financeira enterprise.'],
            ['name' => 'financial.dashboard', 'label' => 'Financeiro: dashboard', 'module' => 'financial', 'action' => 'dashboard', 'description' => 'Acessar dashboard financeiro estratégico.'],
            ['name' => 'financial_transactions.view', 'label' => 'Transações financeiras: visualizar', 'module' => 'financial', 'action' => 'transactions.view', 'description' => 'Visualizar contas, receitas e despesas.'],
            ['name' => 'financial_transactions.create', 'label' => 'Transações financeiras: criar', 'module' => 'financial', 'action' => 'transactions.create', 'description' => 'Preparar contas a pagar e receber.'],
            ['name' => 'financial_transactions.update', 'label' => 'Transações financeiras: atualizar', 'module' => 'financial', 'action' => 'transactions.update', 'description' => 'Atualizar transações pendentes.'],
            ['name' => 'financial_transactions.pay', 'label' => 'Transações financeiras: pagar', 'module' => 'financial', 'action' => 'transactions.pay', 'description' => 'Registrar pagamentos com fluxo de caixa.'],
            ['name' => 'financial_transactions.receive', 'label' => 'Transações financeiras: receber', 'module' => 'financial', 'action' => 'transactions.receive', 'description' => 'Registrar recebimentos com fluxo de caixa.'],
            ['name' => 'financial_transactions.cancel', 'label' => 'Transações financeiras: cancelar', 'module' => 'financial', 'action' => 'transactions.cancel', 'description' => 'Cancelar transações pendentes.'],
            ['name' => 'financial_accounts.view', 'label' => 'Contas financeiras: visualizar', 'module' => 'financial', 'action' => 'accounts.view', 'description' => 'Visualizar contas e saldos.'],
            ['name' => 'financial_accounts.manage', 'label' => 'Contas financeiras: gerenciar', 'module' => 'financial', 'action' => 'accounts.manage', 'description' => 'Gerenciar contas financeiras.'],
            ['name' => 'financial_dre.view', 'label' => 'DRE: visualizar', 'module' => 'financial', 'action' => 'dre.view', 'description' => 'Visualizar DRE e snapshots.'],
            ['name' => 'financial_dre.generate', 'label' => 'DRE: gerar', 'module' => 'financial', 'action' => 'dre.generate', 'description' => 'Gerar DRE mensal.'],
            ['name' => 'financial_closing.execute', 'label' => 'Fechamento financeiro: executar', 'module' => 'financial', 'action' => 'closing.execute', 'description' => 'Executar fechamento mensal.'],
            ['name' => 'financial_reports.view', 'label' => 'Relatórios financeiros: visualizar', 'module' => 'financial', 'action' => 'reports.view', 'description' => 'Consultar relatórios financeiros estratégicos.'],
            ['name' => 'financial_reports.generate', 'label' => 'Relatórios financeiros: gerar', 'module' => 'financial', 'action' => 'reports.generate', 'description' => 'Gerar nova execução imutável de relatório.'],
            ['name' => 'financial_reports.download', 'label' => 'Relatórios financeiros: baixar', 'module' => 'financial', 'action' => 'reports.download', 'description' => 'Baixar exportação privada auditada.'],
            ['name' => 'financial_reports.manage_templates', 'label' => 'Relatórios financeiros: templates', 'module' => 'financial', 'action' => 'reports.manage_templates', 'description' => 'Gerenciar templates de relatórios.'],
            ['name' => 'financial_kpis.view', 'label' => 'KPIs financeiros: visualizar', 'module' => 'financial', 'action' => 'kpis.view', 'description' => 'Consultar snapshots históricos de KPIs.'],
            ['name' => 'financial_kpis.generate', 'label' => 'KPIs financeiros: gerar', 'module' => 'financial', 'action' => 'kpis.generate', 'description' => 'Gerar snapshots históricos de KPIs.'],
            ['name' => 'financial_analysis.view', 'label' => 'Análises financeiras: visualizar', 'module' => 'financial', 'action' => 'analysis.view', 'description' => 'Consultar análises financeiras estratégicas.'],
            ['name' => 'financial_analysis.costs', 'label' => 'Análises financeiras: custos', 'module' => 'financial', 'action' => 'analysis.costs', 'description' => 'Consultar custos e margens sensíveis.'],
            ['name' => 'financial_analysis.revenues', 'label' => 'Análises financeiras: receitas', 'module' => 'financial', 'action' => 'analysis.revenues', 'description' => 'Consultar receitas por fonte pagadora.'],
            ['name' => 'financial_analysis.glosses', 'label' => 'Análises financeiras: glosas', 'module' => 'financial', 'action' => 'analysis.glosses', 'description' => 'Consultar impacto e recuperação de glosas.'],
            ['name' => 'financial_analysis.comparative', 'label' => 'Análises financeiras: comparativos', 'module' => 'financial', 'action' => 'analysis.comparative', 'description' => 'Consultar comparativos mensais e anuais.'],
            ['name' => 'financial_strategic_dashboard.view', 'label' => 'Dashboard financeiro estratégico: visualizar', 'module' => 'financial', 'action' => 'strategic_dashboard.view', 'description' => 'Acessar indicadores financeiros sensíveis.'],
            ['name' => 'system.health.view', 'label' => 'Sistema: visualizar saúde', 'module' => 'system', 'action' => 'health.view', 'description' => 'Consultar verificações técnicas protegidas do ambiente.'],
            ['name' => 'system.metrics.view', 'label' => 'Sistema: visualizar métricas', 'module' => 'system', 'action' => 'metrics.view', 'description' => 'Consultar métricas operacionais protegidas.'],
            ['name' => 'profile.update', 'label' => 'Perfil: atualizar', 'module' => 'profile', 'action' => 'update', 'description' => 'Atualizar o proprio perfil e preferencias.'],
        ];
    }

    public static function roleDefinitions(): array
    {
        $roles = [
            'master' => ['label' => 'Master', 'description' => 'Acesso soberano ao NephroCore.', 'permissions' => self::permissionNames()],
            'administrator' => ['label' => 'Administrador', 'description' => 'Governança operacional, usuários e configurações.', 'permissions' => [
                'dashboard.view', 'users.view', 'users.create', 'users.update', 'base_registries.view', 'base_registries.manage', 'patients.view', 'patients.create', 'patients.update',
                'patient_documents.view', 'patient_documents.upload', 'patient_documents.update', 'patient_documents.download',
                'patient_documents.approve', 'patient_documents.reject', 'patient_documents.archive', 'patient_documents.manage_categories',
                'patient_timeline.view', 'patient_timeline.create', 'patient_timeline.update', 'patient_timeline.advanced_view', 'patient_timeline.print',
                'patient_contacts.view', 'patient_contacts.create', 'patient_contacts.update', 'patient_contacts.activate', 'patient_contacts.deactivate', 'patient_contacts.set_primary', 'patient_contacts.manage_authorizations', 'clinical_records.manage',
                'clinical_conditions.view', 'clinical_conditions.create', 'clinical_conditions.update',
                'patient_allergies.view', 'patient_allergies.create', 'patient_allergies.update',
                'patient_risk_factors.view', 'patient_risk_factors.create', 'patient_risk_factors.update',
                'clinical_alerts.view',
                'medical_appointments.view', 'medical_appointments.create', 'medical_appointments.update', 'medical_appointments.confirm', 'medical_appointments.check_in', 'medical_appointments.cancel', 'medical_appointments.reschedule', 'medical_appointments.no_show', 'medical_appointment_schedules.view', 'medical_appointment_schedules.manage', 'medical_appointment_blocks.view', 'medical_appointment_blocks.manage',
                'patient_portal.view', 'patient_portal.create_account', 'patient_portal.send_invite', 'patient_portal.deactivate', 'patient_portal.reset_access', 'patient_portal.manage_visibility',
                'soap_notes.view',
                'multidisciplinary_notes.view',
                'medical_prescriptions.view',
                'exam_requests.view', 'exam_results.view', 'exam_catalog.view', 'exam_attachments.download',
                'diagnoses.view', 'diagnostic_codes.search',
                'clinical.view', 'clinical.manage', 'clinical_records.view', 'dialysis.view', 'dialysis.manage', 'dialysis_facility.view', 'dialysis_facility.manage', 'dialysis_sectors.view', 'dialysis_sectors.create', 'dialysis_sectors.update', 'dialysis_sectors.delete', 'dialysis_rooms.view', 'dialysis_rooms.create', 'dialysis_rooms.update', 'dialysis_rooms.delete', 'dialysis_stations.view', 'dialysis_stations.create', 'dialysis_stations.update', 'dialysis_stations.change_status', 'dialysis_machines.view', 'dialysis_machines.create', 'dialysis_machines.update', 'dialysis_machines.change_status', 'dialysis_machines.move', 'dialysis_machines.retire', 'dialysis_machines.block', 'dialysis_machine_events.view', 'dialysis_machine_events.create', 'dialysis_machine_events.resolve', 'dialysis_machine_maintenance.view', 'hemodialysis_sessions.view', 'hemodialysis_sessions.create', 'hemodialysis_sessions.update', 'hemodialysis_sessions.cancel', 'hemodialysis_board.view', 'dialysis_room_dashboard.view', 'dialysis_room_dashboard.live_data', 'dialysis_room_dashboard.quick_actions', 'dialysis_indicators.view', 'dialysis_indicators.calculate', 'dialysis_indicators.view_trends', 'dialysis_indicators.view_adequacy_report', 'dialysis_indicators.export_report', 'dialysis_indicators.recalculate', 'clinical_protocols.view', 'clinical_protocols.execute', 'clinical_protocols.approve', 'clinical_protocols.manage', 'clinical_protocols.audit', 'nursing_sae.view', 'nursing_sae.create', 'nursing_sae.update', 'nursing_sae.close', 'nursing_sae.check_interventions', 'nursing_sae.dashboard', 'nursing_sae.audit', 'nursing_sae.nanda.view', 'nursing_sae.nanda.suggest', 'nursing_sae.nanda.manage_catalog', 'nursing_sae.nic.view', 'nursing_sae.nic.suggest', 'nursing_sae.nic.manage_catalog', 'nursing_checklists.view', 'nursing_checklist_templates.view', 'nursing_checklist_templates.create', 'nursing_checklist_templates.update', 'nursing_checklist_templates.manage_items', 'dialysis_prescriptions.view', 'hemodialysis_monitoring.view', 'hemodialysis_monitoring.board', 'hemodialysis_monitoring.simulate', 'hemodialysis_alerts.view', 'billing.view', 'billing.manage',
                'insurance_providers.view', 'insurance_providers.create', 'insurance_providers.update',
                'insurance_plans.view', 'insurance_plans.create', 'insurance_plans.update',
                'patient_insurances.view', 'patient_insurances.create', 'patient_insurances.update', 'coverage.validate',
                'inventory.view', 'inventory.manage', 'compliance.view', 'analytics.view', 'settings.manage',
                'permissions.manage', 'security.view', 'security.manage', 'sessions.view', 'sessions.manage',
                'users.activate', 'users.deactivate', 'users.force_logout', 'users.reset_password',
                'organizations.view', 'organizations.create', 'organizations.update',
                'clinics.view', 'clinics.create', 'clinics.update',
                'units.view', 'units.create', 'units.update', 'units.switch', 'units.assign_users',
                'audit.view', 'digital_signatures.view', 'digital_signatures.prepare', 'digital_signatures.cancel', 'signed_documents.view', 'signed_documents.download', 'signed_documents.validate', 'compliance.dashboard.view', 'profile.update',
                'notifications.view', 'notifications.manage', 'notifications.send', 'notifications.broadcast',
                'notifications.preferences.update', 'notifications.security.view',
            ]],
            'doctor' => ['label' => 'Medico', 'description' => 'Atuacao clinica, prontuario e visao assistencial.', 'permissions' => [
                'dashboard.view', 'patients.view', 'patients.create', 'patients.update', 'clinical.view', 'clinical.manage', 'clinical_records.manage', 'dialysis.view', 'dialysis_facility.view', 'dialysis_sectors.view', 'dialysis_rooms.view', 'dialysis_stations.view', 'dialysis_machines.view', 'hemodialysis_sessions.view', 'hemodialysis_incidents.review', 'hemodialysis_board.view', 'dialysis_room_dashboard.view', 'dialysis_room_dashboard.live_data', 'dialysis_room_dashboard.medical_view', 'dialysis_indicators.view', 'dialysis_indicators.calculate', 'dialysis_indicators.input_lab_data', 'dialysis_indicators.view_trends', 'dialysis_indicators.view_adequacy_report', 'dialysis_indicators.export_report', 'dialysis_indicators.recalculate', 'clinical_protocols.view', 'clinical_protocols.execute', 'clinical_protocols.approve', 'clinical_protocols.audit', 'nursing_sae.view', 'nursing_sae.dashboard', 'nursing_sae.nanda.view', 'nursing_sae.nanda.suggest', 'nursing_sae.nic.view', 'nursing_sae.nic.suggest', 'nursing_checklists.view', 'dialysis_prescriptions.view', 'dialysis_prescriptions.create', 'dialysis_prescriptions.update', 'dialysis_prescriptions.finalize', 'dialysis_prescriptions.cancel', 'dialysis_prescriptions.version', 'hemodialysis_monitoring.view', 'hemodialysis_monitoring.board', 'hemodialysis_alerts.view', 'hemodialysis_alerts.resolve',
                'patient_documents.view', 'patient_documents.upload', 'patient_documents.update', 'patient_documents.download', 'patient_documents.approve', 'patient_documents.view_sensitive',
                'patient_timeline.view', 'patient_timeline.create', 'patient_timeline.update', 'patient_timeline.pin', 'patient_timeline.view_restricted', 'patient_timeline.view_confidential', 'patient_timeline.advanced_view', 'patient_timeline.review', 'patient_timeline.require_attention', 'patient_timeline.manage_patient_visibility', 'patient_timeline.export', 'patient_timeline.print',
                'patient_contacts.view', 'patient_contacts.create', 'patient_contacts.update', 'patient_contacts.view_sensitive_notes', 'patient_contacts.manage_authorizations',
                'clinical_conditions.view', 'clinical_conditions.create', 'clinical_conditions.update', 'clinical_conditions.resolve',
                'patient_allergies.view', 'patient_allergies.create', 'patient_allergies.update',
                'patient_risk_factors.view', 'patient_risk_factors.create', 'patient_risk_factors.update',
                'clinical_alerts.view',
                'medical_appointments.view', 'medical_appointments.update', 'medical_appointments.start', 'medical_appointments.finish', 'medical_appointment_schedules.view',
                'patient_portal.view', 'patient_portal.manage_visibility',
                'soap_notes.view', 'soap_notes.create', 'soap_notes.update', 'soap_notes.finalize', 'soap_notes.correct', 'soap_notes.cancel', 'soap_notes.view_confidential',
                'multidisciplinary_notes.view', 'multidisciplinary_notes.view_confidential',
                'medical_prescriptions.view', 'medical_prescriptions.create', 'medical_prescriptions.update', 'medical_prescriptions.finalize', 'medical_prescriptions.cancel', 'medical_prescriptions.suspend', 'medical_prescription_items.manage', 'medical_prescriptions.view_confidential',
                'exam_requests.view', 'exam_requests.create', 'exam_requests.update', 'exam_requests.submit', 'exam_requests.cancel', 'exam_results.view', 'exam_results.create', 'exam_results.review', 'exam_results.download', 'exam_catalog.view', 'exam_catalog.manage', 'exam_attachments.upload', 'exam_attachments.download',
                'digital_signatures.view', 'digital_signatures.prepare', 'digital_signatures.sign', 'digital_signatures.reject', 'digital_signatures.cancel', 'signed_documents.view', 'signed_documents.download', 'signed_documents.validate',
                'diagnoses.view', 'diagnoses.create', 'diagnoses.update', 'diagnoses.confirm', 'diagnoses.rule_out', 'diagnoses.resolve', 'diagnoses.set_primary', 'diagnostic_codes.search', 'diagnostic_codes.manage',
                'insurance_providers.view', 'insurance_plans.view', 'patient_insurances.view',
                'analytics.view', 'units.switch', 'profile.update', 'notifications.view', 'notifications.clinical.view', 'notifications.preferences.update',
            ]],
            'nurse' => ['label' => 'Enfermeiro', 'description' => 'Operação assistencial e hemodiálise.', 'permissions' => [
                'dashboard.view', 'patients.view', 'patients.update', 'clinical.view', 'clinical_records.manage', 'dialysis.view', 'dialysis.manage', 'dialysis_facility.view', 'dialysis_sectors.view', 'dialysis_rooms.view', 'dialysis_stations.view', 'dialysis_stations.change_status', 'dialysis_machines.view', 'dialysis_machines.change_status', 'dialysis_machine_events.view', 'dialysis_machine_events.create', 'hemodialysis_sessions.view', 'hemodialysis_sessions.create', 'hemodialysis_sessions.update', 'hemodialysis_sessions.start', 'hemodialysis_sessions.end', 'hemodialysis_sessions.cancel', 'hemodialysis_measurements.view', 'hemodialysis_measurements.create', 'hemodialysis_incidents.create', 'hemodialysis_incidents.resolve', 'hemodialysis_incidents.review', 'hemodialysis_board.view', 'dialysis_room_dashboard.view', 'dialysis_room_dashboard.live_data', 'dialysis_room_dashboard.quick_actions', 'dialysis_room_dashboard.nursing_view', 'dialysis_indicators.view', 'dialysis_indicators.input_lab_data', 'dialysis_indicators.view_trends', 'clinical_protocols.view', 'clinical_protocols.execute', 'nursing_sae.view', 'nursing_sae.create', 'nursing_sae.update', 'nursing_sae.close', 'nursing_sae.check_interventions', 'nursing_sae.dashboard', 'nursing_sae.nanda.view', 'nursing_sae.nanda.suggest', 'nursing_sae.nanda.link', 'nursing_sae.nic.view', 'nursing_sae.nic.suggest', 'nursing_sae.nic.prescribe', 'nursing_sae.nic.link', 'nursing_checklists.view', 'nursing_checklists.run', 'nursing_checklists.complete', 'nursing_checklists.sign', 'nursing_checklists.cancel', 'dialysis_prescriptions.view', 'session_prescriptions.apply', 'session_prescriptions.override', 'hemodialysis_monitoring.view', 'hemodialysis_monitoring.board', 'hemodialysis_monitoring.create_measurement', 'hemodialysis_monitoring.simulate', 'hemodialysis_alerts.view', 'hemodialysis_alerts.acknowledge', 'hemodialysis_alerts.resolve', 'hemodialysis_alerts.dismiss', 'inventory.view', 'units.switch', 'profile.update',
                'patient_documents.view', 'patient_documents.upload', 'patient_documents.download',
                'patient_timeline.view', 'patient_timeline.create', 'patient_timeline.update', 'patient_timeline.view_restricted', 'patient_timeline.advanced_view', 'patient_timeline.review', 'patient_timeline.require_attention',
                'patient_contacts.view', 'patient_contacts.create', 'patient_contacts.update',
                'clinical_conditions.view', 'clinical_conditions.create', 'clinical_conditions.update',
                'patient_allergies.view', 'patient_allergies.create', 'patient_allergies.update',
                'patient_risk_factors.view', 'patient_risk_factors.create', 'patient_risk_factors.update',
                'clinical_alerts.view',
                'medical_appointments.view', 'medical_appointments.check_in', 'medical_appointment_schedules.view',
                'patient_portal.view',
                'soap_notes.view',
                'multidisciplinary_notes.view', 'multidisciplinary_notes.create', 'multidisciplinary_notes.update', 'multidisciplinary_notes.finalize', 'multidisciplinary_notes.correct', 'multidisciplinary_notes.cancel', 'multidisciplinary_notes.nursing',
                'medical_prescriptions.view',
                'exam_requests.view', 'exam_requests.create', 'exam_requests.update', 'exam_results.view', 'exam_results.create', 'exam_catalog.view', 'exam_attachments.upload', 'exam_attachments.download',
                'digital_signatures.view', 'digital_signatures.prepare', 'signed_documents.view',
                'diagnoses.view', 'diagnostic_codes.search',
                'insurance_providers.view', 'insurance_plans.view', 'patient_insurances.view',
                'notifications.view', 'notifications.clinical.view', 'notifications.preferences.update',
            ]],
            'operator' => ['label' => 'Operador', 'description' => 'Execucao operacional controlada.', 'permissions' => [
                'dashboard.view', 'patients.view', 'patients.create', 'dialysis.view', 'dialysis_facility.view', 'dialysis_sectors.view', 'dialysis_rooms.view', 'dialysis_stations.view', 'dialysis_machines.view', 'hemodialysis_sessions.view', 'hemodialysis_sessions.create', 'hemodialysis_board.view', 'dialysis_room_dashboard.view', 'dialysis_room_dashboard.live_data', 'dialysis_indicators.view', 'nursing_checklists.view', 'medical_appointments.view', 'medical_appointments.create', 'medical_appointments.confirm', 'medical_appointments.check_in', 'medical_appointments.cancel', 'medical_appointments.reschedule', 'medical_appointment_schedules.view', 'medical_appointment_blocks.view', 'dialysis_prescriptions.view', 'hemodialysis_monitoring.view', 'hemodialysis_monitoring.board', 'inventory.view', 'units.switch', 'profile.update',
                'patient_documents.view', 'patient_documents.upload',
                'patient_timeline.view', 'patient_timeline.create',
                'patient_contacts.view', 'patient_contacts.create', 'patient_contacts.update',
                'clinical_conditions.view', 'patient_allergies.view', 'patient_risk_factors.view',
                'exam_requests.view', 'exam_results.view', 'exam_catalog.view',
                'digital_signatures.view',
                'diagnoses.view',
                'patient_portal.view', 'patient_portal.send_invite',
                'insurance_providers.view', 'insurance_plans.view', 'patient_insurances.view', 'patient_insurances.create',
                'notifications.view', 'notifications.preferences.update',
            ]],
            'billing' => ['label' => 'Faturamento', 'description' => 'Operação financeira, convênios e faturamento.', 'permissions' => [
                'dashboard.view', 'patients.view', 'billing.view', 'billing.manage', 'analytics.view', 'units.switch', 'profile.update',
                'patient_documents.view', 'patient_documents.upload', 'patient_documents.download',
                'patient_timeline.view',
                'patient_contacts.view', 'patient_contacts.create', 'patient_contacts.update',
                'insurance_providers.view', 'insurance_providers.create', 'insurance_providers.update', 'insurance_providers.delete',
                'insurance_plans.view', 'insurance_plans.create', 'insurance_plans.update', 'insurance_plans.delete',
                'patient_insurances.view', 'patient_insurances.create', 'patient_insurances.update', 'patient_insurances.activate', 'patient_insurances.deactivate', 'coverage.validate',
                'notifications.view', 'notifications.preferences.update',
            ]],
            'financial_manager' => ['label' => 'Gestor Financeiro', 'description' => 'Gestão financeira enterprise, DRE, caixa e fechamento.', 'permissions' => [
                'dashboard.view', 'financial.view', 'financial.dashboard', 'financial_transactions.view', 'financial_transactions.create', 'financial_transactions.update', 'financial_transactions.pay', 'financial_transactions.receive', 'financial_transactions.cancel', 'financial_accounts.view', 'financial_accounts.manage', 'financial_dre.view', 'financial_dre.generate', 'financial_closing.execute', 'billing.view', 'purchases.view', 'units.switch', 'profile.update', 'notifications.view', 'notifications.preferences.update',
            ]],
            'inventory_manager' => ['label' => 'Gestor de Estoque', 'description' => 'Gestão de estoque, farmácia e insumos críticos.', 'permissions' => [
                'dashboard.view', 'inventory.view', 'inventory.manage', 'analytics.view', 'units.switch', 'profile.update',
                'notifications.view', 'notifications.preferences.update',
            ]],
            'pharmacist' => ['label' => 'Farmacêutico', 'description' => 'Revisão farmacêutica, dispensação e conciliação medicamentosa.', 'permissions' => [
                'dashboard.view', 'clinical.view', 'patients.view', 'medical_prescriptions.view', 'inventory.view', 'inventory_items.view', 'inventory_batches.view', 'inventory_movements.view', 'pharmacy.view', 'pharmacy.dashboard', 'pharmacy_reviews.view', 'pharmacy_reviews.approve', 'pharmacy_reviews.reject', 'pharmacy_dispensations.view', 'pharmacy_dispensations.create', 'pharmacy_dispensations.separate', 'pharmacy_dispensations.dispense', 'pharmacy_dispensations.deliver', 'pharmacy_dispensations.cancel', 'pharmacy_interventions.view', 'pharmacy_interventions.create', 'pharmacy_interventions.resolve', 'medication_reconciliations.view', 'medication_reconciliations.create', 'medication_reconciliations.update', 'medication_reconciliations.complete', 'patient_timeline.view', 'notifications.view', 'notifications.clinical.view', 'notifications.preferences.update', 'units.switch', 'profile.update',
            ]],
            'auditor' => ['label' => 'Auditor', 'description' => 'Compliance, auditoria e indicadores sem operação assistencial.', 'permissions' => [
                'dashboard.view', 'compliance.view', 'analytics.view', 'security.view', 'sessions.view',
                'organizations.view', 'clinics.view', 'units.view',
                'audit.view', 'audit.export', 'audit.manage', 'digital_signatures.view', 'signed_documents.view', 'signed_documents.download', 'signed_documents.validate', 'compliance.audit.view', 'compliance.audit.export',
                'patient_documents.view', 'patient_documents.download',
                'patient_timeline.view', 'patient_timeline.advanced_view', 'patient_timeline.export', 'patient_timeline.print', 'dialysis_facility.view', 'dialysis_sectors.view', 'dialysis_rooms.view', 'dialysis_stations.view', 'dialysis_machines.view', 'dialysis_machine_events.view', 'dialysis_machine_maintenance.view', 'hemodialysis_sessions.view', 'hemodialysis_measurements.view', 'hemodialysis_board.view', 'dialysis_room_dashboard.view', 'dialysis_indicators.view', 'dialysis_indicators.view_adequacy_report', 'clinical_protocols.view', 'clinical_protocols.audit', 'nursing_sae.view', 'nursing_sae.dashboard', 'nursing_sae.audit', 'nursing_sae.nanda.view', 'nursing_sae.nic.view', 'nursing_checklists.view', 'nursing_checklist_templates.view', 'dialysis_prescriptions.view', 'hemodialysis_monitoring.view', 'hemodialysis_alerts.view',
                'patient_contacts.view',
                'clinical_conditions.view', 'patient_allergies.view', 'patient_risk_factors.view', 'clinical_alerts.view',
                'medical_appointments.view', 'medical_appointment_schedules.view', 'medical_appointment_blocks.view',
                'patient_portal.view',
                'soap_notes.view',
                'multidisciplinary_notes.view',
                'medical_prescriptions.view',
                'exam_requests.view', 'exam_results.view', 'exam_results.download', 'exam_catalog.view', 'exam_attachments.download',
                'diagnoses.view',
                'insurance_providers.view', 'insurance_plans.view', 'patient_insurances.view',
                'compliance.dashboard.view', 'profile.update', 'notifications.view', 'notifications.security.view',
            ]],
        ];

        $manage = ['healthcare_professionals.view', 'healthcare_professionals.create', 'healthcare_professionals.update', 'healthcare_professionals.deactivate', 'healthcare_professionals.manage_assignments', 'healthcare_professionals.manage_specialties', 'healthcare_professionals.manage_teams'];
        $roles['administrator']['permissions'] = array_values(array_unique(array_merge($roles['administrator']['permissions'], $manage)));
        foreach (['doctor', 'nurse', 'operator', 'auditor'] as $role) {
            $roles[$role]['permissions'][] = 'healthcare_professionals.view';
        }
        $rosterManage = ['professional_rosters.view', 'professional_rosters.create', 'professional_rosters.update', 'professional_rosters.approve', 'professional_rosters.publish', 'professional_rosters.archive', 'professional_roster_shifts.manage', 'professional_shift_types.view', 'professional_shift_types.manage', 'professional_shift_swaps.view', 'professional_shift_swaps.request', 'professional_shift_swaps.approve', 'professional_shift_swaps.reject', 'professional_shift_attendance.view', 'professional_shift_attendance.manage', 'professional_workload.view'];
        $roles['administrator']['permissions'] = array_values(array_unique(array_merge($roles['administrator']['permissions'], $rosterManage)));
        foreach (['doctor', 'nurse'] as $role) {
            $roles[$role]['permissions'] = array_values(array_unique(array_merge($roles[$role]['permissions'], ['professional_rosters.view', 'professional_shift_types.view', 'professional_shift_swaps.view', 'professional_shift_swaps.request', 'professional_shift_attendance.view', 'professional_workload.view'])));
        }
        $roles['nurse']['permissions'][] = 'professional_shift_attendance.manage';
        $roles['operator']['permissions'] = array_values(array_unique(array_merge($roles['operator']['permissions'], ['professional_rosters.view', 'professional_shift_types.view', 'professional_shift_swaps.view', 'professional_shift_attendance.view', 'professional_shift_attendance.manage', 'professional_workload.view'])));
        $roles['auditor']['permissions'] = array_values(array_unique(array_merge($roles['auditor']['permissions'], ['professional_rosters.view', 'professional_shift_types.view', 'professional_shift_swaps.view', 'professional_shift_attendance.view', 'professional_workload.view'])));
        $schedulingAll = ['scheduling_rules.view', 'scheduling_rules.manage', 'scheduling_conflicts.view', 'scheduling_conflicts.resolve', 'scheduling_conflicts.override', 'scheduling_suggestions.view', 'scheduling_suggestions.accept', 'scheduling_suggestions.reject', 'scheduling_engine.evaluate'];
        $schedulingCare = ['scheduling_rules.view', 'scheduling_conflicts.view', 'scheduling_suggestions.view', 'scheduling_suggestions.accept', 'scheduling_suggestions.reject', 'scheduling_engine.evaluate'];
        $roles['administrator']['permissions'] = array_values(array_unique(array_merge($roles['administrator']['permissions'], $schedulingAll)));
        foreach (['doctor', 'nurse'] as $role) {
            $roles[$role]['permissions'] = array_values(array_unique(array_merge($roles[$role]['permissions'], $schedulingCare)));
        }
        $roles['operator']['permissions'] = array_values(array_unique(array_merge($roles['operator']['permissions'], ['scheduling_rules.view', 'scheduling_conflicts.view', 'scheduling_conflicts.resolve', 'scheduling_suggestions.view', 'scheduling_suggestions.accept', 'scheduling_suggestions.reject', 'scheduling_engine.evaluate'])));
        $roles['auditor']['permissions'] = array_values(array_unique(array_merge($roles['auditor']['permissions'], ['scheduling_rules.view', 'scheduling_conflicts.view', 'scheduling_suggestions.view'])));
        $operationsAll = ['operations_realtime_panel.view', 'operations_realtime_panel.live_data', 'operations_realtime_panel.alerts', 'operations_realtime_panel.unit_snapshot', 'operations_realtime_panel.flow'];
        $roles['administrator']['permissions'] = array_values(array_unique(array_merge($roles['administrator']['permissions'], $operationsAll)));
        $roles['doctor']['permissions'] = array_values(array_unique(array_merge($roles['doctor']['permissions'], ['operations_realtime_panel.view', 'operations_realtime_panel.live_data', 'operations_realtime_panel.alerts'])));
        $roles['nurse']['permissions'] = array_values(array_unique(array_merge($roles['nurse']['permissions'], ['operations_realtime_panel.view', 'operations_realtime_panel.live_data', 'operations_realtime_panel.alerts', 'operations_realtime_panel.flow'])));
        $roles['operator']['permissions'] = array_values(array_unique(array_merge($roles['operator']['permissions'], ['operations_realtime_panel.view', 'operations_realtime_panel.live_data', 'operations_realtime_panel.flow'])));
        $roles['auditor']['permissions'] = array_values(array_unique(array_merge($roles['auditor']['permissions'], ['operations_realtime_panel.view'])));
        $safetyAll = ['inventory_safety.view', 'inventory_safety.manage', 'inventory_safety.block', 'inventory_safety.release', 'inventory_safety.dispose', 'inventory_expiration_alerts.view', 'inventory_expiration_alerts.resolve', 'inventory_recall_alerts.view', 'inventory_recall_alerts.resolve', 'inventory_recall_alerts.patient_exposure'];
        $safetyView = ['inventory_safety.view', 'inventory_expiration_alerts.view', 'inventory_recall_alerts.view'];
        $safetyClinical = ['inventory_safety.view', 'inventory_expiration_alerts.view', 'inventory_recall_alerts.view', 'inventory_recall_alerts.patient_exposure'];
        $traceAll = ['inventory_traceability.view', 'inventory_traceability.reports', 'inventory_traceability.patient_exposure', 'inventory_recalls.view', 'inventory_recalls.create', 'inventory_recalls.update', 'inventory_recalls.close', 'inventory_recalls.quarantine', 'inventory_recalls.dispose', 'inventory_recalls.release'];
        $traceView = ['inventory_traceability.view', 'inventory_recalls.view'];
        $traceClinical = ['inventory_traceability.view', 'inventory_traceability.patient_exposure', 'inventory_recalls.view'];
        $inventoryAll = array_merge(['inventory.view', 'inventory.manage', 'inventory.dashboard', 'inventory_items.view', 'inventory_items.create', 'inventory_items.update', 'inventory_batches.view', 'inventory_batches.create', 'inventory_batches.update', 'inventory_movements.view', 'inventory_movements.entry', 'inventory_movements.exit', 'inventory_movements.adjust', 'inventory_transfers.view', 'inventory_transfers.request', 'inventory_transfers.approve', 'inventory_transfers.complete', 'inventory_counts.view', 'inventory_counts.create', 'inventory_counts.adjust', 'inventory_alerts.view', 'inventory_controlled_items.manage'], $traceAll);
        $inventoryView = array_merge(['inventory.view', 'inventory.dashboard', 'inventory_items.view', 'inventory_batches.view', 'inventory_movements.view', 'inventory_transfers.view', 'inventory_counts.view', 'inventory_alerts.view'], $traceView);
        $roles['administrator']['permissions'] = array_values(array_unique(array_merge($roles['administrator']['permissions'], $inventoryAll, $safetyAll)));
        $roles['inventory_manager']['permissions'] = array_values(array_unique(array_merge($roles['inventory_manager']['permissions'], $inventoryAll, $safetyAll)));
        $roles['nurse']['permissions'] = array_values(array_unique(array_merge($roles['nurse']['permissions'], ['inventory.view', 'inventory.dashboard', 'inventory_items.view', 'inventory_batches.view', 'inventory_movements.view', 'inventory_movements.exit', 'inventory_alerts.view'], $traceClinical, $safetyView)));
        $roles['doctor']['permissions'] = array_values(array_unique(array_merge($roles['doctor']['permissions'], ['inventory.view', 'inventory_items.view', 'inventory_batches.view'], $traceClinical, $safetyClinical)));
        $roles['operator']['permissions'] = array_values(array_unique(array_merge($roles['operator']['permissions'], ['inventory.view', 'inventory.dashboard', 'inventory_items.view', 'inventory_batches.view', 'inventory_batches.create', 'inventory_movements.view', 'inventory_movements.entry', 'inventory_transfers.view', 'inventory_transfers.request', 'inventory_transfers.complete', 'inventory_alerts.view'], $traceView, $safetyView)));
        $roles['auditor']['permissions'] = array_values(array_unique(array_merge($roles['auditor']['permissions'], $inventoryView, ['inventory_traceability.reports', 'inventory_traceability.patient_exposure'], $safetyClinical)));
        $roles['billing']['permissions'] = array_values(array_unique(array_merge($roles['billing']['permissions'], ['inventory.view', 'inventory_items.view', 'inventory_batches.view', 'inventory_movements.view'])));
        $purchaseAll = ['purchases.view', 'purchases.dashboard', 'purchase_orders.view', 'purchase_orders.create', 'purchase_orders.update', 'purchase_orders.submit_approval', 'purchase_orders.approve', 'purchase_orders.cancel', 'purchase_orders.close', 'purchase_receipts.view', 'purchase_receipts.create', 'purchase_receipts.post', 'purchase_receipts.cancel', 'supplier_qualifications.view', 'supplier_qualifications.manage', 'purchase_suggestions.view'];
        $purchaseView = ['purchases.view', 'purchases.dashboard', 'purchase_orders.view', 'purchase_receipts.view', 'supplier_qualifications.view', 'purchase_suggestions.view'];
        $roles['administrator']['permissions'] = array_values(array_unique(array_merge($roles['administrator']['permissions'], $purchaseAll)));
        $roles['inventory_manager']['permissions'] = array_values(array_unique(array_merge($roles['inventory_manager']['permissions'], $purchaseAll)));
        $roles['operator']['permissions'] = array_values(array_unique(array_merge($roles['operator']['permissions'], ['purchases.view', 'purchase_orders.view', 'purchase_orders.create', 'purchase_receipts.view', 'purchase_receipts.create'])));
        $roles['nurse']['permissions'] = array_values(array_unique(array_merge($roles['nurse']['permissions'], ['purchases.view', 'purchase_orders.view', 'purchase_suggestions.view'])));
        $roles['auditor']['permissions'] = array_values(array_unique(array_merge($roles['auditor']['permissions'], $purchaseView)));
        $roles['billing']['permissions'] = array_values(array_unique(array_merge($roles['billing']['permissions'], ['purchases.view', 'purchases.dashboard', 'purchase_orders.view', 'purchase_receipts.view'])));
        $pharmacyAll = ['pharmacy.view', 'pharmacy.dashboard', 'pharmacy_reviews.view', 'pharmacy_reviews.approve', 'pharmacy_reviews.reject', 'pharmacy_dispensations.view', 'pharmacy_dispensations.create', 'pharmacy_dispensations.separate', 'pharmacy_dispensations.dispense', 'pharmacy_dispensations.deliver', 'pharmacy_dispensations.cancel', 'pharmacy_interventions.view', 'pharmacy_interventions.create', 'pharmacy_interventions.resolve', 'medication_reconciliations.view', 'medication_reconciliations.create', 'medication_reconciliations.update', 'medication_reconciliations.complete'];
        $roles['pharmacist']['permissions'] = array_values(array_unique(array_merge($roles['pharmacist']['permissions'], $pharmacyAll)));
        $roles['pharmacist']['permissions'] = array_values(array_unique(array_merge($roles['pharmacist']['permissions'], ['inventory_safety.view', 'inventory_safety.manage', 'inventory_safety.block', 'inventory_safety.dispose', 'inventory_expiration_alerts.view', 'inventory_recall_alerts.view'])));
        $roles['administrator']['permissions'] = array_values(array_unique(array_merge($roles['administrator']['permissions'], ['pharmacy.view', 'pharmacy.dashboard'])));
        $roles['doctor']['permissions'] = array_values(array_unique(array_merge($roles['doctor']['permissions'], ['pharmacy.view', 'pharmacy_interventions.view'])));
        $roles['nurse']['permissions'] = array_values(array_unique(array_merge($roles['nurse']['permissions'], ['pharmacy.view', 'pharmacy_dispensations.view', 'pharmacy_dispensations.deliver'])));
        $roles['operator']['permissions'] = array_values(array_unique(array_merge($roles['operator']['permissions'], ['pharmacy.view', 'pharmacy_dispensations.view', 'pharmacy_dispensations.separate'])));
        $roles['auditor']['permissions'] = array_values(array_unique(array_merge($roles['auditor']['permissions'], ['pharmacy.view', 'pharmacy.dashboard', 'pharmacy_reviews.view', 'pharmacy_dispensations.view', 'pharmacy_interventions.view', 'medication_reconciliations.view'])));
        $consumptionAll = ['patient_consumptions.view', 'patient_consumptions.create', 'patient_consumptions.update', 'patient_consumptions.confirm', 'patient_consumptions.cancel', 'patient_consumption_protocols.view', 'patient_consumption_protocols.manage', 'patient_consumptions.return', 'patient_consumptions.waste', 'patient_consumptions.dashboard'];
        $roles['administrator']['permissions'] = array_values(array_unique(array_merge($roles['administrator']['permissions'], $consumptionAll)));
        $roles['nurse']['permissions'] = array_values(array_unique(array_merge($roles['nurse']['permissions'], ['patient_consumptions.view', 'patient_consumptions.create', 'patient_consumptions.confirm', 'patient_consumptions.return', 'patient_consumption_protocols.view'])));
        $roles['pharmacist']['permissions'] = array_values(array_unique(array_merge($roles['pharmacist']['permissions'], ['patient_consumptions.view', 'patient_consumptions.confirm', 'patient_consumptions.waste', 'patient_consumption_protocols.view'])));
        $roles['doctor']['permissions'] = array_values(array_unique(array_merge($roles['doctor']['permissions'], ['patient_consumptions.view', 'patient_consumption_protocols.view'])));
        $roles['operator']['permissions'] = array_values(array_unique(array_merge($roles['operator']['permissions'], ['patient_consumptions.view', 'patient_consumptions.create', 'patient_consumption_protocols.view'])));
        $roles['auditor']['permissions'] = array_values(array_unique(array_merge($roles['auditor']['permissions'], ['patient_consumptions.view', 'patient_consumptions.dashboard', 'patient_consumption_protocols.view'])));
        $financialAll = ['financial.view', 'financial.dashboard', 'financial_transactions.view', 'financial_transactions.create', 'financial_transactions.update', 'financial_transactions.pay', 'financial_transactions.receive', 'financial_transactions.cancel', 'financial_accounts.view', 'financial_accounts.manage', 'financial_dre.view', 'financial_dre.generate', 'financial_closing.execute'];
        $roles['financial_manager']['permissions'] = array_values(array_unique(array_merge($roles['financial_manager']['permissions'], $financialAll)));
        $roles['administrator']['permissions'] = array_values(array_unique(array_merge($roles['administrator']['permissions'], ['financial.view', 'financial.dashboard'])));
        $roles['billing']['permissions'] = array_values(array_unique(array_merge($roles['billing']['permissions'], ['financial.view', 'financial_transactions.view', 'financial_transactions.create', 'financial_transactions.pay', 'financial_transactions.receive', 'financial_accounts.view'])));
        $roles['auditor']['permissions'] = array_values(array_unique(array_merge($roles['auditor']['permissions'], ['financial.view', 'financial.dashboard', 'financial_transactions.view', 'financial_accounts.view', 'financial_dre.view'])));
        $roles['operator']['permissions'] = array_values(array_unique(array_merge($roles['operator']['permissions'], ['financial.view', 'financial_transactions.view'])));
        $financialReportsAll = ['financial_reports.view', 'financial_reports.generate', 'financial_reports.download', 'financial_reports.manage_templates', 'financial_kpis.view', 'financial_kpis.generate', 'financial_analysis.view', 'financial_analysis.costs', 'financial_analysis.revenues', 'financial_analysis.glosses', 'financial_analysis.comparative', 'financial_strategic_dashboard.view'];
        $roles['financial_manager']['permissions'] = array_values(array_unique(array_merge($roles['financial_manager']['permissions'], $financialReportsAll)));
        $roles['administrator']['permissions'] = array_values(array_unique(array_merge($roles['administrator']['permissions'], ['financial_reports.view', 'financial_kpis.view', 'financial_strategic_dashboard.view'])));
        $roles['billing']['permissions'] = array_values(array_unique(array_merge($roles['billing']['permissions'], ['financial_reports.view', 'financial_reports.generate', 'financial_kpis.view', 'financial_analysis.view', 'financial_analysis.revenues', 'financial_analysis.glosses'])));
        $roles['auditor']['permissions'] = array_values(array_unique(array_merge($roles['auditor']['permissions'], ['financial_reports.view', 'financial_reports.download', 'financial_kpis.view', 'financial_analysis.view', 'financial_analysis.costs', 'financial_analysis.revenues', 'financial_analysis.glosses', 'financial_analysis.comparative', 'financial_strategic_dashboard.view'])));
        $roles['administrator']['permissions'] = array_values(array_unique(array_merge($roles['administrator']['permissions'], ['system.health.view', 'system.metrics.view'])));
        $roles['auditor']['permissions'] = array_values(array_unique(array_merge($roles['auditor']['permissions'], ['system.health.view', 'system.metrics.view'])));
        $susAll = ['sus.view', 'sus.dashboard', 'sus_competencies.view', 'sus_competencies.manage', 'sus_competencies.close', 'sus_apacs.view', 'sus_apacs.create', 'sus_apacs.update', 'sus_bpas.view', 'sus_billings.view', 'sus_billings.generate', 'sus_billings.validate', 'sus_billings.export', 'sus_glosses.view', 'sus_glosses.resolve'];
        $roles['billing']['permissions'] = array_values(array_unique(array_merge($roles['billing']['permissions'], $susAll)));
        $roles['administrator']['permissions'] = array_values(array_unique(array_merge($roles['administrator']['permissions'], ['sus.view', 'sus.dashboard'])));
        $roles['auditor']['permissions'] = array_values(array_unique(array_merge($roles['auditor']['permissions'], ['sus.view', 'sus.dashboard', 'sus_competencies.view', 'sus_apacs.view', 'sus_bpas.view', 'sus_billings.view', 'sus_glosses.view'])));
        $roles['doctor']['permissions'] = array_values(array_unique(array_merge($roles['doctor']['permissions'], ['sus_apacs.view'])));
        $roles['operator']['permissions'] = array_values(array_unique(array_merge($roles['operator']['permissions'], ['sus.view', 'sus_competencies.view', 'sus_apacs.view', 'sus_apacs.create'])));
        $insuranceBillingAll = ['insurance_billing.view', 'insurance_billing.dashboard', 'insurance_billing_batches.view', 'insurance_billing_batches.create', 'insurance_billing_batches.validate', 'insurance_billing_batches.export', 'insurance_billing_batches.close', 'insurance_billing_guides.view', 'insurance_billing_guides.create', 'insurance_billing_guides.validate', 'insurance_billing_exports.view', 'insurance_billing_glosses.view', 'insurance_billing_glosses.appeal', 'tiss_versions.view'];
        $roles['billing']['permissions'] = array_values(array_unique(array_merge($roles['billing']['permissions'], $insuranceBillingAll)));
        $roles['administrator']['permissions'] = array_values(array_unique(array_merge($roles['administrator']['permissions'], ['insurance_billing.view', 'insurance_billing.dashboard'])));
        $roles['auditor']['permissions'] = array_values(array_unique(array_merge($roles['auditor']['permissions'], ['insurance_billing.view', 'insurance_billing.dashboard', 'insurance_billing_batches.view', 'insurance_billing_guides.view', 'insurance_billing_exports.view', 'insurance_billing_glosses.view', 'tiss_versions.view'])));
        $roles['operator']['permissions'] = array_values(array_unique(array_merge($roles['operator']['permissions'], ['insurance_billing.view', 'insurance_billing_guides.view', 'insurance_billing_guides.create'])));
        $roles['billing']['permissions'] = array_values(array_unique(array_merge($roles['billing']['permissions'], ['insurance_billing_batches.submit', 'insurance_billing_batches.cancel', 'insurance_billing_guides.update', 'insurance_billing_guides.cancel', 'insurance_billing_exports.download', 'insurance_billing_glosses.resolve', 'tiss_versions.manage'])));
        foreach (['doctor', 'nurse', 'operator', 'auditor'] as $role) {
            $roles[$role]['permissions'] = array_values(array_unique(array_merge($roles[$role]['permissions'], ['clinical_records.view'])));
        }
        $roles['admin'] = [
            'label' => 'Administrador legado',
            'description' => 'Alias compatível com instalações legadas que usam o slug admin.',
            'permissions' => $roles['administrator']['permissions'],
        ];

        return $roles;
    }

    public static function navigation(): array
    {
        $items = [
            ['group' => 'Geral', 'key' => 'dashboard', 'label' => 'Central', 'icon' => 'home', 'href' => route('home'), 'permission' => 'dashboard.view'],
            ['group' => 'Geral', 'key' => 'demo-guide', 'label' => 'Guia da demo', 'icon' => 'presentation', 'href' => route('demo-guide'), 'permission' => 'dashboard.view', 'badge' => 'MVP'],
            ['group' => 'Geral', 'key' => 'operations', 'label' => 'Operação agora', 'icon' => 'monitor-dot', 'href' => route('operations.realtime-panel.index'), 'permission' => 'operations_realtime_panel.view', 'badge' => 'Agora'],
            ['group' => 'Geral', 'key' => 'notifications', 'label' => 'Notificações', 'icon' => 'bell', 'href' => route('notifications.index'), 'permission' => 'notifications.view', 'badge' => 'Fila'],
            ['group' => 'Assistencial', 'key' => 'clinical', 'label' => 'Pacientes', 'icon' => 'stethoscope', 'href' => route('clinical.patients.index'), 'permission' => 'clinical.view', 'badge' => 'Prontuário'],
            ['group' => 'Assistencial', 'key' => 'scheduling', 'label' => 'Agenda', 'icon' => 'calendar-check', 'href' => route('scheduling.index'), 'permission' => 'scheduling_conflicts.view', 'badge' => 'Conflitos'],
            ['group' => 'Assistencial', 'key' => 'clinical_protocols', 'label' => 'Protocolos', 'icon' => 'clipboard-check', 'href' => route('clinical-protocols.dashboard'), 'permission' => 'clinical_protocols.view', 'badge' => 'Tarefas'],
            ['group' => 'Assistencial', 'key' => 'nursing_sae', 'label' => 'Enfermagem / SAE', 'icon' => 'clipboard-list', 'href' => route('nursing-sae.dashboard'), 'permission' => 'nursing_sae.view', 'badge' => 'SAE'],
            ['group' => 'Assistencial', 'key' => 'pharmacy', 'label' => 'Farmácia clínica', 'icon' => 'pill', 'href' => route('pharmacy.dashboard'), 'permission' => 'pharmacy.view', 'badge' => 'Clínica'],
            ['group' => 'Hemodiálise', 'key' => 'dialysis', 'label' => 'Sala e sessões HD', 'icon' => 'heart-pulse', 'href' => route('dialysis.room-dashboard.index'), 'permission' => 'dialysis_room_dashboard.view', 'badge' => 'Sala HD'],
            ['group' => 'Receita e suprimentos', 'key' => 'billing', 'label' => 'Faturamento', 'icon' => 'receipt', 'href' => route('billing.insurance-providers.index'), 'permission' => 'billing.view', 'badge' => 'Ativo'],
            ['group' => 'Receita e suprimentos', 'key' => 'sus', 'label' => 'SUS', 'icon' => 'receipt', 'href' => route('sus.dashboard'), 'permission' => 'sus.view', 'badge' => 'APAC/BPA'],
            ['group' => 'Receita e suprimentos', 'key' => 'insurance-billing', 'label' => 'Convênios TISS', 'icon' => 'file-text', 'href' => route('insurance-billing.dashboard'), 'permission' => 'insurance_billing.view', 'badge' => 'Guias'],
            ['group' => 'Receita e suprimentos', 'key' => 'inventory', 'label' => 'Estoque', 'icon' => 'package', 'href' => route('inventory.dashboard'), 'permission' => 'inventory.view', 'badge' => 'Ativo'],
            ['group' => 'Receita e suprimentos', 'key' => 'purchases', 'label' => 'Compras', 'icon' => 'shopping-cart', 'href' => route('purchases.dashboard'), 'permission' => 'purchases.view', 'badge' => 'Pedidos'],
            ['group' => 'Gestão', 'key' => 'administration', 'label' => 'Administração', 'icon' => 'building-2', 'href' => Route::has('administration.units.index') ? route('administration.units.index') : route('administration.users.index'), 'permission' => 'units.view', 'badge' => 'Equipe'],
            ['group' => 'Gestão', 'key' => 'security', 'label' => 'Usuários e permissões', 'icon' => 'shield-check', 'href' => route('administration.security.index'), 'permission' => 'security.view', 'badge' => 'OK'],
            ['group' => 'Gestão', 'key' => 'compliance', 'label' => 'Auditoria / logs', 'icon' => 'shield-check', 'href' => route('compliance.index'), 'permission' => 'compliance.dashboard.view', 'badge' => 'LGPD'],
            ['group' => 'Gestão', 'key' => 'analytics', 'label' => 'Relatórios', 'icon' => 'bar-chart-3', 'href' => route('analytics.index'), 'permission' => 'analytics.view', 'badge' => 'Painéis'],
        ];

        if (config('nephrocore.system.mvp_mode')) {
            $mvpKeys = [
                'dashboard',
                'demo-guide',
                'clinical',
                'scheduling',
                'dialysis',
                'inventory',
                'administration',
                'security',
                'compliance',
                'analytics',
            ];

            return collect($items)
                ->filter(fn (array $item): bool => in_array($item['key'], $mvpKeys, true))
                ->map(function (array $item): array {
                    if ($item['key'] === 'scheduling') {
                        $item['label'] = 'Agenda';
                        $item['href'] = route('clinical.appointments.index');
                        $item['permission'] = 'medical_appointments.view';
                        $item['badge'] = 'Hoje';
                    }

                    if ($item['key'] === 'analytics') {
                        $item['label'] = 'Relatórios';
                        $item['badge'] = 'MVP';
                    }

                    return $item;
                })
                ->values()
                ->all();
        }

        return collect($items)
            ->reject(fn (array $item): bool => $item['key'] === 'demo-guide')
            ->values()
            ->all();
    }

    public static function dashboardModules(): array
    {
        return [
            ['key' => 'clinical', 'title' => 'Clínico', 'icon' => 'stethoscope', 'permission' => 'clinical.view', 'description' => 'Prontuário, evoluções e plano assistencial.', 'status' => 'Clínico'],
            ['key' => 'dialysis', 'title' => 'Hemodiálise', 'icon' => 'heart-pulse', 'permission' => 'dialysis.view', 'description' => 'Sessões, cadeiras, máquinas e prescrições HD.', 'status' => 'Operacional'],
            ['key' => 'billing', 'title' => 'Faturamento', 'icon' => 'receipt', 'permission' => 'billing.view', 'description' => 'SUS, convênios, TISS e ciclo financeiro.', 'status' => 'Financeiro'],
            ['key' => 'inventory', 'title' => 'Estoque', 'icon' => 'package', 'permission' => 'inventory.view', 'description' => 'Farmácia, insumos e estoque crítico.', 'status' => 'Suprimentos'],
            ['key' => 'compliance', 'title' => 'Compliance', 'icon' => 'shield-check', 'permission' => 'compliance.view', 'description' => 'LGPD, auditoria e governança assistencial.', 'status' => 'Governança'],
            ['key' => 'analytics', 'title' => 'Indicadores', 'icon' => 'bar-chart-3', 'permission' => 'analytics.view', 'description' => 'Indicadores executivos e assistenciais.', 'status' => 'Inteligência'],
        ];
    }

    public static function dashboardMetricsFor(?User $user): Collection
    {
        return collect();
    }

    public static function permissionNames(): array
    {
        return collect(self::permissions())->pluck('name')->all();
    }
}
