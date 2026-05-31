# Linha do Tempo Clínica Avançada

A timeline avançada evolui `patient_timeline_events` sem recriar a tabela original. Ela adiciona metadados visuais, prioridade, agrupamentos, revisão clínica, sinalização de atenção e controle explícito de visibilidade no portal.

## Modelagem

A migration complementar adiciona `source_label`, `icon`, `color`, `priority`, `event_group`, vínculos com episódio/prontuário/entrada, `is_patient_visible`, `patient_friendly_summary`, `is_system_generated`, `is_clinically_relevant`, `requires_attention`, `attention_reason`, `reviewed_at` e `reviewed_by`.

Os campos legados `patient_visible`, `patient_visible_from` e `patient_visible_until` continuam válidos. O portal considera `patient_visible` ou `is_patient_visible`, nunca eventos confidenciais.

## Serviços

- `PatientTimelineQueryService`: filtros, busca, paginação, ordenação e agrupamento.
- `PatientTimelineVisualizationService`: cards, ícones, cores, ações e links autorizados.
- `PatientTimelineInsightService`: críticos, atenção, não revisados, marcos e contadores por módulo.
- `PatientTimelineExportService`: CSV e dados para impressão.
- `PatientTimelineService`: revisão, atenção, visibilidade ao paciente, auditoria e notificações.

## Filtros e Modos

Filtros disponíveis: período, categoria, tipo, severidade, visibilidade, origem, importantes, críticos, fixados, atenção, não revisados, visíveis ao paciente, automáticos e manuais.

Modos: compacto, detalhado e linha de cuidado.

## Revisão e Atenção

Eventos podem ser marcados como revisados (`reviewed_at`, `reviewed_by`) ou como exigindo atenção (`requires_attention`, `attention_reason`). A revisão limpa a pendência de atenção.

## Portal do Paciente

A liberação ao portal usa `is_patient_visible` e mantém compatibilidade com `patient_visible`. Eventos confidenciais não são exibidos ao paciente. O portal usa `patient_friendly_summary` quando existir para evitar linguagem técnica.

## Vínculos

Cards podem exibir links para prontuário, SOAP, prescrição, exames, documentos e diagnósticos quando metadados e permissões permitirem. O service aplica RBAC antes de montar cada link.

## Exportação e Impressão

`GET /clinical/patients/{patient}/timeline/export` gera CSV com data, categoria, tipo, título, severidade, origem e criador.  
`GET /clinical/patients/{patient}/timeline/print` gera view limpa para impressão.

## Auditoria e LGPD

São auditados: acesso avançado, exportação, impressão, revisão, atenção, limpeza de atenção, liberação e ocultação no portal. Metadados incluem paciente, evento, unidade, ação, categoria, severidade e visibilidade.

## Permissões

Novas permissões: `patient_timeline.advanced_view`, `patient_timeline.review`, `patient_timeline.require_attention`, `patient_timeline.manage_patient_visibility`, `patient_timeline.export` e `patient_timeline.print`.

Auditores exportam/imprimem, mas não alteram eventos. Médicos possuem fluxo clínico completo. Enfermagem revisa e sinaliza atenção. Operadores permanecem limitados.
