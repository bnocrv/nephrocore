# Auditoria Enterprise

## Rastreabilidade de estoque

Eventos auditados incluem visualização de rastreabilidade, exposição de pacientes, criação/atualização/encerramento de recall, quarentena, liberação, descarte e geração de relatório sanitário.
O NephroCore registra trilhas de auditoria na tabela `audit_logs`, preparada para LGPD, compliance médico, investigação de incidentes e rastreabilidade administrativa.

## Estrutura

Campos principais:

- `uuid`
- `user_id`
- `session_id`
- `module`
- `action`
- `event`
- `auditable_type` / `auditable_id`
- `subject_type` / `subject_id`
- `severity`
- `status`
- `description`
- `old_values`
- `new_values`
- `metadata`
- `ip_address`
- `user_agent`
- `route_name`
- `url`
- `method`
- `source`
- `occurred_at`

## Severidades

- `info`
- `notice`
- `warning`
- `critical`

## Status

- `success`
- `failed`
- `blocked`

## Enums

Os enums ficam em `app/Modules/Compliance/Enums`:

- `AuditSeverity`
- `AuditStatus`
- `AuditModule`
- `AuditAction`

## Logger Central

`App\Modules\Compliance\Services\AuditLogger` registra eventos em contexto web ou CLI sem derrubar o fluxo principal se a auditoria falhar.

Métodos principais:

- `log()`
- `info()`
- `warning()`
- `critical()`
- `success()`
- `failed()`
- `blocked()`
- `forModel()`

## Sanitização

`AuditSanitizer` remove dados sensíveis antes de persistir:

- `password`
- `remember_token`
- `two_factor_secret`
- `recovery_codes`
- tokens
- secrets

Valores sensíveis são redigidos como `[REDACTED]` ou removidos quando vêm do trait auditável.

## Eventos Auditados

- login, falha de login e logout;
- solicitação e conclusão de reset de senha;
- alteração de senha;
- usuários criados, atualizados, desativados e reativados;
- reset administrativo de senha;
- logout forçado;
- ações sensíveis confirmadas ou bloqueadas;
- bloqueios de master protegido;
- acesso negado por role, permission, módulo, painel ou usuário inativo;
- visualização da matriz RBAC;
- visualização/exportação dos audit logs.

## Consulta

Rotas:

- `GET /compliance`
- `GET /compliance/audit-logs`
- `GET /compliance/audit-logs/{auditLog}`
- `GET /compliance/audit-logs/export`

Filtros disponíveis:

- usuário;
- módulo;
- ação;
- severidade;
- status;
- período;
- IP;
- busca textual.

## Como Auditar Novos Módulos

Use `AuditLogger` nos services do módulo, preferencialmente próximo à regra de negócio:

```php
app(AuditLogger::class)->success('clinical.patient_updated', $patient, [
    'reason' => 'manual_update',
], request());
```

Para models importantes, aplique o trait `Auditable`, validando antes se os campos sensíveis estão cobertos pela sanitização.
# Atualização: Notificações

O sistema audita envio de notificações sensíveis, alertas de segurança, marcação em massa como lida, falha de email e alteração de preferências. O conteúdo sensível é omitido ou resumido.

## Atualização: Pacientes

Criação, atualização, ativação, desativação, transferência e óbito de pacientes são auditados com identificadores operacionais e sem expor observações sensíveis em notificações.

## Atualização: Convênios

Operadoras, planos, vínculos paciente-convênio, troca de principal, desativação e validação de cobertura são auditados com `patient_id`, `provider_id`, `plan_id` e `unit_id`.

## Atualização: Documentos do Paciente

Criação, upload de versão, download, aprovação, rejeição, arquivamento, alteração de metadados e acesso sensível são auditados com `patient_id`, `document_id`, `version_id`, `checksum`, `unit_id` e confidencialidade. O conteúdo do arquivo não é logado.

## Atualização: Timeline Clínica

Eventos da timeline auditam criação, atualização, remoção, pin/unpin e visualizações restritas ou confidenciais com `patient_id`, `timeline_event_id`, categoria, severidade, visibilidade e unidade.

A timeline avançada também audita acesso avançado, exportação, impressão, marcação como revisado, sinalização/limpeza de atenção e liberação/remoção de visibilidade no portal.

# Atualização: Estrutura HD

Setores, salas e posições HD auditam criação, alteração, mudança de status, bloqueio/desbloqueio, manutenção e acesso ao mapa operacional com `unit_id`, `sector_id`, `room_id`, `station_id`, `old_status` e `new_status`.

## Contatos do Paciente

O módulo de contatos registra criação, atualização, ativação/desativação, troca de contato principal, alterações de autorização e acesso a `sensitive_notes`. O conteúdo sensível não deve ser replicado em notificações ou metadata de auditoria.
# Atualização: Perfil Clínico

Eventos de comorbidades, alergias e fatores de risco são auditados com metadados de paciente, unidade, severidade e entidade clínica. Alterações de alerta, severidade, resolução e isolamento têm rastreabilidade dedicada.

# Atualização: Portal do Paciente

O portal registra criação de conta, convite, aceite, login, logout, visualização/download de documentos, visualização de timeline, desativação e reset. Eventos do guard `patient` usam `user_id = null` e guardam a identidade do paciente em metadata para não misturar com usuários internos.

# Atualização: Evolução SOAP

O módulo SOAP registra criação de rascunho, atualização, finalização, correção, cancelamento, acesso confidencial e tentativas bloqueadas. O metadata evita conteúdo clínico sensível completo e mantém identificadores técnicos para rastreabilidade LGPD.

# Atualização: Evolução Multidisciplinar

Notas multidisciplinares registram criação, atualização, finalização, correção, cancelamento, acesso confidencial e tentativas bloqueadas. O metadata inclui paciente, prontuário, nota, disciplina, unidade e confidencialidade.

# Atualização: Prescrição Médica

Prescrições registram criação, atualização, finalização, suspensão, cancelamento, alertas identificados e tentativas bloqueadas. Itens registram criação, atualização, suspensão e cancelamento.

# Atualização: Diagnósticos CID/CIAP

Diagnósticos registram criação, atualização, confirmação, descarte, resolução, alteração de principal e buscas CID/CIAP quando realizadas no endpoint clínico. Metadata mantém paciente, diagnóstico, código, status, severidade e unidade.
# Atualização: exames

Eventos auditados: `exam_requests.created`, `exam_requests.updated`, `exam_requests.submitted`, `exam_requests.cancelled`, `exam_items.created`, `exam_items.updated`, `exam_results.created`, `exam_results.reviewed`, `exam_results.critical`, `exam_attachments.uploaded` e `exam_attachments.downloaded`.

# Atualização: assinatura digital

Eventos auditados: `digital_signatures.prepared`, `digital_signatures.signed`, `digital_signatures.rejected`, `digital_signatures.cancelled`, `digital_signatures.validated`, `signed_documents.downloaded` e `signed_documents.manifest_downloaded`.

# Atualização: máquinas HD

O módulo de máquinas registra `dialysis_machine.created`, `dialysis_machine.updated`, `dialysis_machine.viewed`, `dialysis_machine.moved`, `dialysis_machine.retired`, `dialysis_machine_event.created` e `dialysis_machine_event.resolved`. Metadados incluem `machine_id`, `unit_id`, `room_id`, `station_id`, status e tipo de evento quando aplicável.
# Auditoria De Prescrição Dialítica

São auditados criação, atualização, finalização, cancelamento, nova versão, aplicação em sessão, override e alertas de parâmetro. A metadata inclui paciente, unidade, prescrição, sessão, status, versão e flag de override.

# Auditoria De Monitoramento HD

São auditados acesso ao board, medição monitorada, alerta criado, alerta reconhecido, alerta resolvido, alerta descartado, simulação gerada e desvio de prescrição. A metadata inclui sessão, paciente, unidade, máquina, estação, alerta, nível e origem.
# Atualização Prompt 33

Eventos auditados: `dialysis_room_dashboard.accessed`, `dialysis_room_dashboard.live_data_accessed` e `dialysis_room_dashboard.quick_viewed`. O endpoint de live data registra apenas uma vez por sessão web para evitar spam de polling.
## Indicadores Dialíticos

Eventos auditados: `dialysis_indicators.calculated`, `dialysis_indicators.lab_data_saved`, `dialysis_indicators.manual_recalculation_requested`, `dialysis_indicators.adequacy_report_exported`, `dialysis_indicators.critical_event_created` e `dialysis_indicators.patient_adequacy_accessed`. Valores laboratoriais não são gravados no log.
## Eventos SAE

A SAE registra `nursing_sae.opened`, `nursing_sae.history_recorded`, `nursing_sae.diagnosis_created`, `nursing_sae.care_plan_created`, `nursing_sae.prescription_created`, `nursing_sae.intervention_checked`, `nursing_sae.evolution_recorded`, `nursing_sae.risk_assessed` e `nursing_sae.closed`.

NANDA registra acesso ao catálogo, sugestões visualizadas, vínculos criados e vínculos removidos.
## NIC

Eventos NIC auditados: catálogo acessado, intervenção visualizada, sugestão visualizada, prescrição criada, vínculo criado, vínculo removido e checklist gerado. Buscas simples não geram evento dedicado para evitar excesso de ruído.
# Auditoria de Checklists de Enfermagem

Templates, itens, execuções, respostas, bloqueios, falhas críticas, conclusões, assinaturas e cancelamentos geram eventos auditáveis com metadata de checklist, paciente, sessão, unidade e status.

# Auditoria de Agenda Médica

Criação, edição, confirmação, check-in, início, finalização, cancelamento, falta, reagendamento e bloqueios de agenda são auditados com metadata de consulta, paciente, profissional, unidade e status.
# Eventos da agenda HD

A agenda registra criação de turno, escala, ocorrência, confirmação, sessão gerada, cancelamento, reagendamento, bloqueio e encaixe urgente.
# Eventos profissionais

Cadastro, edição, vínculo interno, especialidades, unidades, equipes e alterações de capacidades profissionais geram trilha auditável.

Escalas registram criação, edição, aprovação, publicação, plantões, trocas, check-in, check-out e faltas.
# Eventos do Motor de Agendamentos

O módulo de agendamentos audita execução manual/automática do motor, criação de conflitos, resolução, ignorar, override e aceite/rejeição de sugestões. Metadados incluem `conflict_id`, `suggestion_id`, `context_type`, `severity` e `unit_id`.
# Painel operacional

O acesso ao Painel Operacional em Tempo Real registra `operations.realtime_panel.viewed`. O endpoint de snapshot registra `operations.realtime_panel.snapshot_viewed`. Endpoints de polling (`data`, `alerts`, `flow`) não gravam auditoria por chamada para evitar ruído operacional.

# Estoque

O estoque audita criação/alteração de itens, criação de lotes, entradas, saídas, consumo, transferências, ajustes, perdas, descartes e acesso operacional a medicamentos controlados.
# Auditoria de Compras

Compras registra eventos para qualificação de fornecedor, criação e atualização de pedidos, envio/aprovação/cancelamento/encerramento, alteração de valor, recebimentos, lote gerado por compra e entrada de estoque.
# Auditoria de Farmácia Clínica

Eventos auditados incluem revisão, aprovação/rejeição, intervenção, dispensação, seleção de lote, entrega, devolução, perda/descarte, conciliação e acesso/dispensação de medicamento controlado.
# Atualização Prompt 52

Eventos `inventory.safety_block_created`, `inventory.safety_block_released`, `inventory.disposal_record_created` e movimentos `inventory.movement_disposal` registram a trilha auditável de segurança sanitária.
# Auditoria de consumo

Eventos auditados: criação, atualização, confirmação, cancelamento, item consumido, devolução, perda e protocolo de consumo. Metadados incluem paciente, sessão, item, lote, quantidade e unidade.

# Auditoria financeira

Eventos auditados: criação/alteração de transação, pagamento, recebimento, cancelamento, fluxo de caixa, geração de DRE e fechamento mensal. Metadados incluem transação, conta, valor, centro de custo, categoria, paciente, fornecedor e unidade.

# Auditoria SUS

Eventos auditados incluem abertura e fechamento de competência, criação e alteração de APAC, vínculo de sessão HD, sessão sem APAC válida, geração e validação de faturamento, exportação preparada, detecção e resolução de glosa.

# Auditoria TISS

Eventos auditados incluem criação de lote e guia, XML preparado, glosa e recurso, com lote, guia, paciente, valor e unidade.
# Eventos financeiros estratégicos

Geração, falha, exportação, download, snapshot KPI e acesso ao dashboard financeiro estratégico geram eventos auditáveis.
