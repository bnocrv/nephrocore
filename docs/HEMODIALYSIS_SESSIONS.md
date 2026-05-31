# Sessões De Hemodiálise

## Consumo de estoque e rastreabilidade

Consumos vinculados à sessão HD podem registrar item, lote, paciente e sessão no estoque. O rastro sanitário permite localizar pacientes e sessões impactadas por recall ou desvio de qualidade.
Sessões HD controlam paciente, unidade, sala, estação, máquina, turno, início, fim, medições, intercorrências e encerramento operacional.

## Prescrição Dialítica

A sessão pode receber a prescrição atual do paciente. A aplicação cria snapshot imutável em `hemodialysis_session_prescriptions`, mantendo a conduta usada mesmo após versionamento posterior. Overrides exigem justificativa, auditoria, timeline e notificação controlada.

## Monitoramento

Sessões em andamento podem receber medições monitoradas, snapshots vivos e alertas. Ao encerrar, o resumo do prontuário inclui alertas críticos, medições críticas e desvios de prescrição relevantes.

## Limitações

Monitoramento em tempo real, TDMS real, Kt/V avançado e prescrição dialítica automática não fazem parte deste módulo.
# Atualização Prompt 33

O Dashboard Sala HD consome sessões do dia/turno e prioriza `in_progress`, `paused`, `waiting`, `scheduled`, `completed` e `interrupted` para representação visual por estação. A rota de quick view expõe resumo protegido por RBAC sem substituir a tela completa da sessão.
## Indicadores Dialíticos

Sessões concluídas podem disparar cálculo de indicadores por `HemodialysisSessionObserver`. A rota `GET /dialysis/sessions/{session}/indicators` mostra Kt/V, URR, UF rate, tempo efetivo e score; `POST /dialysis/sessions/{session}/indicators/calculate` permite recálculo autorizado.
## Integração SAE

Sessões de hemodiálise podem ter SAE vinculada por `session_id`. A SAE permite histórico, diagnóstico, plano de cuidado, prescrição de enfermagem, checagem, evolução intra/pós sessão e avaliação de riscos sem alterar a prescrição dialítica.
# Integração com Checklists de Enfermagem

Sessões HD agora podem exibir e executar checklists de enfermagem em `/dialysis/sessions/{session}/checklists`. Templates pré-HD e pós-HD marcados como obrigatórios no fluxo podem bloquear, de forma leve e auditável, o início ou encerramento da sessão até conclusão do checklist.
# Integração com agenda operacional

Sessões podem ser geradas a partir de ocorrências confirmadas da agenda HD. O vínculo `hemodialysis_schedule_occurrence_id` impede duplicidade e preserva rastreabilidade.
# Integração com profissionais

Sessões HD podem referenciar médico, enfermeiro e técnico responsáveis por `professional_id`, preservando os campos legados por usuário.
# Integração com estoque

Sessões HD podem registrar consumo de insumos pela rota `dialysis.sessions.inventory-consumption.store`. O consumo gera movimento `consumption`, vincula paciente e sessão, atualiza saldo e preserva auditoria.
# Medicamentos Dispensados na Sessão

Dispensações podem ser vinculadas à sessão de hemodiálise para preservar rastreabilidade paciente-lote-sessão e apoiar administração/preparo durante o cuidado.
# Consumo HD

Sessões HD podem vincular consumos clínicos por paciente e sessão. A confirmação do consumo baixa itens comuns de hemodiálise com rastreabilidade por lote e permite devolução parcial quando houver sobra.

# Integração com faturamento SUS

Ao concluir uma sessão HD, o observer tenta vinculá-la à APAC válida do paciente na competência aberta. Sessão cancelada, APAC expirada ou ausência de autorização não entram em produção e geram trilha auditável.

# Integração com convênios

Sessões HD concluídas podem originar guia SP/SADT preparada por convênio. Sessões canceladas ou em andamento são bloqueadas.
