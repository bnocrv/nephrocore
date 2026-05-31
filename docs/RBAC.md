# RBAC Enterprise do NephroCore

## Contatos do Paciente

Permissões adicionadas: `patient_contacts.view`, `patient_contacts.create`, `patient_contacts.update`, `patient_contacts.activate`, `patient_contacts.deactivate`, `patient_contacts.set_primary`, `patient_contacts.view_sensitive_notes` e `patient_contacts.manage_authorizations`.

Master possui todas. Administrador gerencia contatos e autorizações. Médico visualiza notas sensíveis e gerencia autorizações. Enfermagem e operação criam/atualizam sem notas sensíveis. Auditor apenas visualiza. Faturamento atua em contatos financeiros.
O NephroCore utiliza `spatie/laravel-permission` como motor oficial de RBAC. A estrutura foi integrada à fundação existente sem remover as tabelas legadas de segurança, permitindo evolução incremental com compatibilidade operacional.

## Modelo

- `roles`: perfis corporativos do sistema. O campo `name` guarda o identificador técnico, como `doctor`; `label` guarda o nome exibido.
- `permissions`: permissões granulares no padrão `module.action`, como `billing.manage`.
- `model_has_roles`: vínculo oficial Spatie entre usuários e perfis.
- `role_has_permissions`: matriz oficial de permissões por perfil.
- `role_user` e `role_permission`: vínculos legados mantidos para transição e compatibilidade.

## Perfis

Perfis enterprise iniciais:

- `master`: acesso total e protegido.
- `administrator`: administração operacional, usuários, módulos e governança.
- `doctor`: foco clínico e assistencial.
- `nurse`: operação assistencial e hemodiálise.
- `operator`: acesso operacional controlado.
- `billing`: faturamento, convênios e visão financeira.
- `inventory_manager`: estoque, farmácia e insumos.
- `auditor`: compliance, auditoria e analytics.

## Permissões

O padrão oficial é:

```text
module.action
```

Exemplos:

- `dashboard.view`
- `users.view`
- `users.create`
- `clinical.manage`
- `billing.view`
- `permissions.manage`
- `security.view`
- `security.manage`
- `sessions.view`
- `sessions.manage`
- `users.force_logout`
- `users.reset_password`
- `master.protect`
- `audit.view`
- `audit.export`
- `audit.manage`
- `compliance.audit.view`
- `compliance.audit.export`
- `compliance.dashboard.view`

A matriz canônica fica em `app/Shared/Support/RbacMatrix.php`. Novas permissões devem ser adicionadas ali antes de serem usadas em rotas, policies ou views.

## Timeline Avançada

As permissões `patient_timeline.advanced_view`, `patient_timeline.review`, `patient_timeline.require_attention`, `patient_timeline.manage_patient_visibility`, `patient_timeline.export` e `patient_timeline.print` controlam a nova experiência clínica. Master possui todas; médicos têm fluxo clínico completo; enfermagem revisa/sinaliza atenção; auditor exporta/imprime sem alterar; operador permanece com visualização limitada.

## Estrutura HD

Permissões adicionadas: `dialysis_facility.*`, `dialysis_sectors.*`, `dialysis_rooms.*` e `dialysis_stations.*`. Administrador gerencia tudo; médico, operador e auditor visualizam; enfermagem visualiza e muda status operacional de posições.

## Seeders

Seeders oficiais:

- `PermissionsSeeder`
- `RolesSeeder`
- `RolePermissionSeeder`

O `SecuritySeeder` chama esses seeders para manter o fluxo de inicialização existente. O `MasterUserSeeder` sincroniza o usuário master com o role `master` do Spatie e com o vínculo legado.

## Policies

Policies preparadas:

- `UserPolicy`
- `DashboardPolicy`
- `PermissionPolicy`
- `ProfilePolicy`
- `SettingsPolicy`

A `Gate::before` em `AppServiceProvider` garante acesso global ao usuário master.

## Middlewares

- `role`: valida perfis.
- `permission`: valida permissões granulares.
- `module.access`: valida acesso por módulo usando `canAccessModule`.
- `sensitive.confirmed`: exige confirmação de senha recente para ações administrativas críticas.
- `active`: bloqueia usuários inativos e invalida a sessão.

## Regras

1. Não verificar permissões diretamente com strings espalhadas em views complexas; centralize em `RbacMatrix` quando o item for navegacional ou estrutural.
2. Controllers devem chamar policies ou middlewares, não conter regras RBAC extensas.
3. Usuário `master` não deve ser desativado por fluxos administrativos comuns.
4. Usuários desativados não podem manter sessões ativas.
5. Novos módulos devem declarar permissões `view` e, quando houver operação, `manage`.
6. Edições futuras da matriz devem ser auditadas antes de habilitar toggles editáveis em produção.
# Atualização: Notificações

Foram adicionadas as permissões `notifications.view`, `notifications.manage`, `notifications.send`, `notifications.preferences.update`, `notifications.broadcast`, `notifications.security.view` e `notifications.clinical.view`, distribuídas por perfil na matriz RBAC.

## Atualização: Pacientes

O módulo de pacientes usa `patients.view`, `patients.create`, `patients.update`, `patients.activate`, `patients.deactivate`, `patients.transfer` e `patients.mark_deceased`. Auditor visualiza, operador cadastra, enfermeiro atualiza, médico e administrador cadastram e atualizam, master executa todas as ações.

## Atualização: Convênios

Foram adicionadas permissões para `insurance_providers`, `insurance_plans`, `patient_insurances` e `coverage.validate`. Billing gerencia, doctor/nurse/auditor consultam e operator pode criar vínculo.

## Atualização: Documentos do Paciente

Foram adicionadas permissões `patient_documents.view`, `upload`, `update`, `download`, `approve`, `reject`, `archive`, `manage_categories` e `view_sensitive`.
Documentos sensíveis exigem permissão explícita.
# Atualização: Permissões Clínicas

Foram adicionadas permissões para `clinical_conditions`, `patient_allergies`, `patient_risk_factors` e `clinical_alerts`. Master recebe tudo; médicos recebem acesso clínico completo; administradores e enfermagem podem visualizar/criar/atualizar; auditor visualiza; operador tem visualização limitada.

# Atualização: Portal do Paciente

Permissões internas adicionadas: `patient_portal.view`, `patient_portal.create_account`, `patient_portal.send_invite`, `patient_portal.deactivate`, `patient_portal.reset_access` e `patient_portal.manage_visibility`. Pacientes não recebem roles internas.

# Atualização: Evolução SOAP

Permissões adicionadas: `soap_notes.view`, `soap_notes.create`, `soap_notes.update`, `soap_notes.finalize`, `soap_notes.correct`, `soap_notes.cancel` e `soap_notes.view_confidential`.

Médico executa o fluxo clínico completo. Enfermeiro, auditor e administrador visualizam conforme escopo. Operador não recebe permissão de escrita médica.

# Atualização: Evolução Multidisciplinar

Permissões adicionadas: `multidisciplinary_notes.view`, `create`, `update`, `finalize`, `correct`, `cancel`, `view_confidential` e permissões por disciplina: `nursing`, `nutrition`, `psychology`, `physiotherapy`, `social_work`, `pharmacy`.

Enfermagem recebe fluxo completo para disciplina `nursing`; médico visualiza, incluindo confidencial quando autorizado; auditor visualiza; administrador visualiza; operador não recebe escrita.

# Atualização: Prescrição Médica

Permissões adicionadas: `medical_prescriptions.view`, `create`, `update`, `finalize`, `cancel`, `suspend`, `medical_prescription_items.manage` e `medical_prescriptions.view_confidential`.

Médico executa criação/finalização/suspensão/cancelamento; enfermagem visualiza; auditor visualiza; administrador visualiza; operador não recebe escrita.

# Atualização: Diagnósticos CID/CIAP

Permissões adicionadas: `diagnoses.view`, `diagnoses.create`, `diagnoses.update`, `diagnoses.confirm`, `diagnoses.rule_out`, `diagnoses.resolve`, `diagnoses.set_primary`, `diagnostic_codes.search` e `diagnostic_codes.manage`.
# Atualização: exames

Permissões adicionadas: `exam_requests.*`, `exam_results.*`, `exam_catalog.*` e `exam_attachments.*`. Master recebe todas; médico cria/envia/revisa; enfermagem cria, lança resultado e envia anexo; auditor visualiza e baixa; operador visualiza de forma limitada.

# Atualização: assinatura digital

Permissões adicionadas: `digital_signatures.view`, `digital_signatures.prepare`, `digital_signatures.sign`, `digital_signatures.reject`, `digital_signatures.cancel`, `signed_documents.view`, `signed_documents.download` e `signed_documents.validate`.

# Atualização: máquinas HD

Permissões adicionadas: `dialysis_machines.*`, `dialysis_machine_events.*` e `dialysis_machine_maintenance.view`. Administrador gerencia tudo; médico e operador visualizam; enfermagem visualiza, muda status e cria eventos; auditor visualiza máquinas, eventos e manutenção.
# Permissões De Prescrição Dialítica

Permissões adicionadas: `dialysis_prescriptions.view`, `create`, `update`, `finalize`, `cancel`, `version`, `session_prescriptions.apply` e `session_prescriptions.override`. Médicos gerenciam prescrição; enfermagem visualiza, aplica e registra override justificado; auditoria apenas visualiza.

# Permissões De Monitoramento HD

Permissões adicionadas: `hemodialysis_monitoring.view`, `board`, `create_measurement`, `simulate`, `hemodialysis_alerts.view`, `acknowledge`, `resolve` e `dismiss`. Enfermagem opera medições e alertas; médicos resolvem alertas clínicos; auditoria visualiza.
# Atualização Prompt 33

Permissões adicionadas: `dialysis_room_dashboard.view`, `dialysis_room_dashboard.live_data`, `dialysis_room_dashboard.quick_actions`, `dialysis_room_dashboard.medical_view` e `dialysis_room_dashboard.nursing_view`. Master recebe todas; administrador recebe visualização, live data e ações rápidas; médico recebe visualização, live data e visão médica; enfermeiro recebe visualização, live data, ações rápidas e visão de enfermagem; operador recebe visualização e live data; auditor recebe apenas visualização.
## Indicadores Dialíticos

Permissões adicionadas: `dialysis_indicators.view`, `calculate`, `input_lab_data`, `view_trends`, `view_adequacy_report`, `export_report` e `recalculate`. Master recebe todas; administrador não recebe inserção de dados laboratoriais; médico recebe todas; enfermagem visualiza, insere lab-data e vê tendências; operador visualiza; auditor visualiza e acessa relatório.
## Permissões SAE

`nursing_sae.view`, `nursing_sae.create`, `nursing_sae.update`, `nursing_sae.close`, `nursing_sae.check_interventions`, `nursing_sae.dashboard` e `nursing_sae.audit` controlam o módulo SAE. Enfermeiros executam o fluxo, médicos visualizam, administradores visualizam indicadores, auditores têm leitura e master tem acesso total.

Permissões NANDA: `nursing_sae.nanda.view`, `nursing_sae.nanda.suggest`, `nursing_sae.nanda.link` e `nursing_sae.nanda.manage_catalog`.

Permissões NIC: `nursing_sae.nic.view`, `nursing_sae.nic.suggest`, `nursing_sae.nic.prescribe`, `nursing_sae.nic.link` e `nursing_sae.nic.manage_catalog`.

Perfis: `master` possui todas; `administrator` visualiza, sugere e gerencia catálogo; `nurse` visualiza, sugere, prescreve e vincula; `doctor` visualiza e sugere; `auditor` somente visualiza.
# Permissões de Checklists de Enfermagem

Foram adicionadas permissões para visualizar, executar, concluir, assinar e cancelar checklists, além de visualizar/criar/atualizar templates e gerenciar itens. Enfermeiros executam o fluxo assistencial; administradores gerenciam templates; médicos, auditores e operadores têm visão conforme perfil.

# Permissões de Agenda Médica

Foram adicionadas permissões para consultas médicas, agendas profissionais e bloqueios. Administradores gerenciam agenda e bloqueios; médicos visualizam/iniciam/finalizam seus atendimentos; enfermagem faz check-in; operadores agendam, confirmam, reagendam e cancelam; auditores apenas visualizam.
# Agenda operacional HD

As permissões `hemodialysis_schedule.*`, `hemodialysis_shifts.*` e `hemodialysis_schedule_blocks.*` separam leitura, board, gestão, confirmação e geração de sessão.
# Permissões de profissionais

O módulo adiciona `healthcare_professionals.view`, `create`, `update`, `deactivate`, `manage_assignments`, `manage_specialties` e `manage_teams`. Master e administrador gerenciam; perfis assistenciais, operador e auditor consultam.

Escalas adicionam permissões `professional_rosters.*`, `professional_roster_shifts.manage`, `professional_shift_types.*`, `professional_shift_swaps.*`, `professional_shift_attendance.*` e `professional_workload.view`.
# Permissões do Motor de Agendamentos

Foram adicionadas permissões para regras, conflitos, sugestões e avaliação do motor: `scheduling_rules.*`, `scheduling_conflicts.*`, `scheduling_suggestions.*` e `scheduling_engine.evaluate`.
# Painel operacional

Permissões do módulo: `operations_realtime_panel.view`, `operations_realtime_panel.live_data`, `operations_realtime_panel.alerts`, `operations_realtime_panel.unit_snapshot` e `operations_realtime_panel.flow`. Master/admin recebem todas; médico recebe view/live_data/alerts; enfermagem recebe view/live_data/alerts/flow; operador recebe view/live_data/flow; auditor recebe somente view.

# Estoque

Permissões granulares de estoque incluem `inventory.dashboard`, `inventory_items.*`, `inventory_batches.*`, `inventory_movements.*`, `inventory_transfers.*`, `inventory_counts.*`, `inventory_alerts.view`, `inventory_controlled_items.manage`, `inventory_traceability.*` e `inventory_recalls.*`. Master, administrador e gestor de estoque recebem acesso completo; auditor lê, consulta exposição e gera relatórios; enfermagem e médicos consultam rastreabilidade/exposição; operador visualiza e executa operações controladas.
# RBAC de Compras

O módulo adiciona permissões para visualização de compras, dashboard, ciclo de pedidos, recebimentos, qualificação de fornecedores e sugestões. Administrador e gerente de estoque recebem acesso total; operador cria pedidos e recebimentos; enfermagem visualiza sugestões; auditor e faturamento acessam visões de consulta/dashboard.
# RBAC de Farmácia Clínica

Foi adicionado o papel `pharmacist` com acesso completo à farmácia clínica. Administrador vê dashboard, médico vê intervenções, enfermagem entrega dispensações, operador separa itens e auditor apenas consulta.
# Atualização Prompt 52

Novas permissões: `inventory_safety.*`, `inventory_expiration_alerts.*` e `inventory_recall_alerts.*`. Exposição de pacientes em recall exige `inventory_recall_alerts.patient_exposure`.
# Permissões de consumo por paciente

O RBAC inclui permissões `patient_consumptions.*` e `patient_consumption_protocols.*`. Administrador recebe todas, enfermagem cria/confirma/devolve, farmácia visualiza/confirma/registra perda, médico visualiza, operador cria/visualiza e auditor visualiza dashboard.

# Permissões financeiras

O RBAC inclui `financial.view`, `financial.dashboard`, `financial_transactions.*`, `financial_accounts.*`, `financial_dre.*` e `financial_closing.execute`. A role `financial_manager` concentra a operação completa.

# Permissões SUS

O módulo adiciona `sus.*`, `sus_competencies.*`, `sus_apacs.*`, `sus_bpas.*`, `sus_billings.*` e `sus_glosses.*`. Faturamento opera o ciclo completo; administrador acessa overview; auditor consulta; médico consulta APAC; operador visualiza e cria APAC de forma limitada.

# Permissões TISS

O módulo adiciona `insurance_billing.*`, `insurance_billing_batches.*`, `insurance_billing_guides.*`, `insurance_billing_exports.*`, `insurance_billing_glosses.*` e `tiss_versions.*`.
# Relatórios financeiros estratégicos

As permissões `financial_reports.*`, `financial_kpis.*`, `financial_analysis.*` e `financial_strategic_dashboard.view` protegem indicadores sensíveis.
