# Dashboard Visual da Sala HD

## Objetivo

Centro operacional visual para salas de hemodiálise, combinando salas, estações, máquinas, sessões, prescrição, snapshots, alertas e intercorrências.

## Services

- `DialysisRoomDashboardService`: filtros, salas, turno, KPIs, mapa, alertas e eventos.
- `DialysisRoomMapService`: estação + máquina + sessão + paciente + snapshot + alertas.
- `DialysisRoomStatusService`: status composto da estação.
- `DialysisRoomKpiService`: ocupação, sessões, alertas, eventos, máquinas e revisões.

## Status Composto

Enum: `DialysisStationCompositeStatus`.

Valores: `available`, `waiting_patient`, `in_session`, `attention`, `critical`, `completed`, `maintenance`, `blocked`, `offline`.

Prioridade: bloqueio/manutenção, evento crítico ou revisão médica pendente, alerta crítico, alerta warning, sessão em andamento, sessão aguardando/agendada, sessão finalizada e livre.

## Polling e JSON

`GET /dialysis/room-dashboard/data` usa polling simples com `fetch`, sem WebSocket obrigatório e sem TDMS real. Aceita `room_id`, `shift`, `date`, `status` e filtros booleanos.

O retorno inclui `rooms`, `selected_room`, `kpis`, `stations`, `alerts`, `critical_events` e `last_updated_at`. Cada estação traz dados normalizados e `actions_available` conforme RBAC.

## KPIs e Integrações

KPIs: ocupação atual, sessões em andamento, cadeiras livres, máquinas em uso, alertas ativos, eventos críticos, revisões médicas pendentes e finalizadas no turno.

Integrações: sessões HD, máquinas, prescrição aplicada/override, snapshots de monitoramento, alertas abertos e intercorrências críticas ou com revisão pendente.

## Permissões e Auditoria

Permissões: `dialysis_room_dashboard.view`, `live_data`, `quick_actions`, `medical_view`, `nursing_view`.

Eventos auditados: `dialysis_room_dashboard.accessed`, `dialysis_room_dashboard.live_data_accessed` e `dialysis_room_dashboard.quick_viewed`. O live data registra apenas uma vez por sessão web para evitar spam de polling.

## Limitações

Sem drag-and-drop, TDMS real ou WebSocket obrigatório. O contrato JSON está preparado para tempo real verdadeiro futuro.
## Indicadores No Card

O card da estação passa a exibir Kt/V compacto, badge de adequação e pendência laboratorial quando há sessão com indicador calculado ou parcialmente calculado. A atualização permanece por polling simples.
## Integração SAE

O payload do mapa da sala inclui `nursing_sae` quando há SAE vinculada à sessão: status, pendências de checagem, riscos alto/crítico, checagens atrasadas e última evolução.
## SAE, NANDA e NIC

O dashboard da sala pode consumir as métricas SAE para destacar SAE aberta, riscos altos/críticos, prescrições NIC ativas, checagens NIC pendentes ou atrasadas e última intervenção realizada no contexto da sessão HD.
# Integração com agenda operacional

O mapa da sala carrega reservas da agenda por cadeira e turno, incluindo confirmação e indicação de sessão já gerada.
# Integração operacional

O dashboard de sala HD alimenta o painel operacional central com sessões em andamento, ocupação de posições, máquinas em uso, alertas HD e eventos críticos.
