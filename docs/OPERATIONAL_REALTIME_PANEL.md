# Painel Operacional em Tempo Real

O painel operacional centraliza a visão da unidade em `GET /operations/realtime-panel`.

## Escopo

- KPIs de pacientes em atendimento, sessões HD, consultas, ocupação, profissionais, alertas, eventos críticos, checklists e conflitos.
- Snapshot multiunidade de salas, posições, máquinas e TDMS preparado.
- Fluxo assistencial com aguardando, consulta, HD, finalizados, pendências e atrasos/no-show.
- Polling JSON em `GET /operations/realtime-panel/data`, sem auditoria por chamada.
- Acesso auditado ao painel e ao snapshot da unidade.

## Rotas

- `operations.realtime-panel.index`
- `operations.realtime-panel.data`
- `operations.realtime-panel.unit-snapshot`
- `operations.realtime-panel.alerts`
- `operations.realtime-panel.flow`

## Permissões

- `operations_realtime_panel.view`
- `operations_realtime_panel.live_data`
- `operations_realtime_panel.alerts`
- `operations_realtime_panel.unit_snapshot`
- `operations_realtime_panel.flow`

Distribuição RBAC: master/admin com acesso completo; médico com visão, live data e alertas; enfermagem com visão, live data, alertas e fluxo; operador com visão, live data e fluxo; auditor somente leitura do painel.

## Serviços

- `OperationalRealtimePanelService`
- `OperationalPanelDataService`
- `OperationalKpiService`
- `OperationalStatusService`
- `OperationalAlertAggregatorService`
- `OperationalUnitSnapshotService`
- `OperationalFlowService`

Todos os serviços aplicam contexto de unidade e usam guards de schema para preservar disponibilidade quando um módulo opcional ainda não tem dados.

## Settings

- `operations_panel_refresh_seconds`
- `operations_panel_show_sensitive_patient_data`
- `operations_panel_high_contrast_mode`
- `operations_panel_tv_mode`
- `operations_panel_alert_threshold_minutes`
- `operations_panel_enable_sound_prepared`
