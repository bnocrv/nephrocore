# Protocolos Clínicos Automatizados

O módulo `ClinicalProtocols` executa protocolos configuráveis para apoio à decisão clínica em hemodiálise. Ele não altera prescrições, medicamentos ou condutas automaticamente.

## Engine

`ClinicalProtocolEngineService` avalia pacientes, sessões e indicadores dialíticos. Protocolos ativos carregam regras de `clinical_protocol_rules`; quando todas as regras ativas são satisfeitas, a engine cria uma execução, uma recomendação e uma tarefa clínica.

## Regras

`ClinicalRuleEvaluatorService` suporta `>`, `<`, `>=`, `<=`, `=`, `!=`, `range`, `contains`, `trend_up` e `trend_down`.

Exemplos:

- `hb < 10`
- `ktv < 1.2`
- `urr < 65`
- `potassium > 5.5`
- `hypotension_episodes_30d >= 2`

## Protocolos Padrão

O seeder `ClinicalProtocolSeeder` cria: Anemia Dialítica, Hipotensão Intradialítica, Hipertensão Persistente, Kt/V Inadequado, URR Inadequada, Hipercalemia, Hiperfosfatemia, Revisão de Acesso Vascular, Falta de Exames e Revisão Nutricional.

## Aprovação

Execuções ficam em `pending_approval`. Profissionais com `clinical_protocols.approve`, tipicamente médicos e master, podem aprovar ou rejeitar com justificativa. Aprovar uma recomendação não altera prescrição automaticamente.

## Auditoria

Eventos registrados via `AuditLogger`:

- `clinical_protocols.protocol_evaluated`
- `clinical_protocols.protocol_triggered`
- `clinical_protocols.recommendation_created`
- `clinical_protocols.recommendation_approved`
- `clinical_protocols.recommendation_rejected`

## Integrações

A engine consome indicadores dialíticos (`Kt/V`, `URR`, UF, adequação), exames laboratoriais, sessões HD, intercorrências e alertas de monitoramento. Jobs agendados fazem avaliação diária e podem ser disparados por sessão ou novo exame em integrações futuras.

Protocolos também podem gerar recomendações de cuidado de enfermagem por `task_type`, como `nursing_medical_review`, `nutrition_review`, reavaliação de risco ou necessidade de evolução SAE.
