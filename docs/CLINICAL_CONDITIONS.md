# Comorbidades e Condições Clínicas

O módulo de perfil clínico permanente registra dados estruturados que acompanham o paciente ao longo do cuidado, sem implementar prontuário SOAP completo, prescrição eletrônica ou motor de diagnóstico.

## Escopo

- `patient_clinical_conditions`: comorbidades, condições crônicas, CID-10 opcional, gravidade, status, isolamento, restrições, contraindicações e observações médicas.
- `patient_allergies`: alergias por tipo, alérgeno, reação, gravidade, confirmação, alerta e conduta de emergência.
- `patient_risk_factors`: fatores de risco ativos ou resolvidos, gravidade, recomendações e observações.

## Severidades e alertas

Condições usam `mild`, `moderate`, `severe` e `critical`. Alergias usam `low`, `moderate`, `severe` e `anaphylactic`. Riscos usam `low`, `moderate`, `high` e `critical`.

Regras implementadas:

- alergia anafilática força alerta crítico;
- condição crítica, contagiosa com isolamento ou com `requires_alert` entra no resumo clínico;
- isolamento gera evento especial na timeline;
- fatores de risco altos ou críticos impactam o snapshot clínico;
- condições resolvidas ou inativas não aparecem como ativas.

## Timeline

Os services usam `PatientTimelineService::automatic()` para registrar:

- condição criada, atualizada, resolvida ou inativada;
- alergia registrada, crítica ou inativada;
- fator de risco identificado, atualizado ou inativado;
- isolamento ativado.

## Auditoria e LGPD

Criação, atualização, resolução, alteração de severidade e alteração de alerta são enviados ao `AuditLogger` com `patient_id`, entidade clínica, `severity` e `unit_id`. Dados sensíveis ficam no contexto clínico e respeitam RBAC e unidade ativa.

## Notificações

`NotificationService` notifica perfis com `clinical_alerts.view` quando houver alergia crítica, condição grave, isolamento ou risco elevado. O objetivo é reduzir ruído operacional.

## Dashboard

`DashboardOverviewService` usa dados reais para pacientes críticos, alergias graves, isolamento, anticoagulação, riscos elevados e prevalência crônica preparada.

## Evolução futura

A modelagem está preparada para prescrição, hemodiálise, SAE, protocolos, exames e internação por meio de IDs de paciente, unidade, timeline e auditoria. O módulo não realiza diagnóstico automático.

# Integração com Prescrição

A prescrição médica consulta alergias ativas para gerar alertas básicos. Esses alertas não bloqueiam automaticamente a conduta médica, apenas destacam risco e registram auditoria.
