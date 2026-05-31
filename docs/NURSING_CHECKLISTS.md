# Checklists Inteligentes de Enfermagem

O módulo cria templates institucionais e execuções rastreáveis para rotinas de enfermagem vinculadas a paciente, sessão HD, máquina, cadeira ou unidade.

## Templates e Itens

- Templates ficam em `nursing_checklist_templates`.
- Itens ficam em `nursing_checklist_template_items`.
- Cada item pode ser obrigatório, ter valor esperado, bloquear conclusão e gerar alerta.
- Templates globais usam `unit_id` nulo; templates locais usam `unit_id` preenchido.

## Execução

- Execuções ficam em `nursing_checklist_runs`.
- Itens respondidos ficam em `nursing_checklist_run_items`.
- Ao iniciar, a execução copia os itens ativos do template para preservar histórico.
- Status disponíveis: pendente, em execução, concluído, bloqueado e cancelado.

## Validações e Bloqueios

- Item obrigatório pendente bloqueia conclusão.
- Item com `blocks_completion` e status `failed` bloqueia conclusão.
- Checklist concluído não deve ser editado livremente.
- Pré-HD e pós-HD podem ser exigidos no fluxo da sessão quando o template tiver `metadata.required_for_session_flow` ou exigir assinatura.

## Sessão HD

A tela da sessão mostra o bloco "Checklists de Enfermagem" e abre `/dialysis/sessions/{session}/checklists`.

- Pré-hemodiálise pode bloquear início.
- Pós-hemodiálise pode bloquear encerramento.
- Status da sessão consolida pendentes, bloqueados, concluídos e falhas críticas.

## Eventos Críticos

Quando item crítico falha, o sistema cria alerta de monitoramento HD se houver sessão vinculada. Se `metadata.create_critical_event` estiver ativo no item, também cria uma intercorrência crítica para revisão.

## Timeline, Auditoria e Notificações

São registrados eventos de início, bloqueio, conclusão, assinatura, cancelamento e falha crítica. A auditoria inclui `checklist_run_id`, `template_id`, `patient_id`, `session_id`, `unit_id` e `status`. Notificações são enviadas apenas para falhas críticas.

## Permissões

- `nursing_checklists.view`
- `nursing_checklists.run`
- `nursing_checklists.complete`
- `nursing_checklists.sign`
- `nursing_checklists.cancel`
- `nursing_checklist_templates.view`
- `nursing_checklist_templates.create`
- `nursing_checklist_templates.update`
- `nursing_checklist_templates.manage_items`

## Limites Atuais

- A decisão clínica continua sendo do profissional.
- O bloqueio é operacional leve e auditável.
- A integração com evento crítico é opcional por metadata do item.
- Não há validação clínica automática de sinais vitais além de valor esperado configurado no item.
