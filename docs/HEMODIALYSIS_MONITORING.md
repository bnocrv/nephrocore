# Monitoramento Clínico HD

O monitoramento HD oferece acompanhamento near real-time de sessões em andamento por polling simples. Ele usa medições registradas, snapshots vivos e alertas clínicos/operacionais sem integrar TDMS real neste momento.

## Dados

- `hemodialysis_session_measurements` recebe campos de origem, máquina, estação, alarme, desvio de prescrição e revisão.
- `hemodialysis_monitoring_alerts` guarda alertas com nível, status, origem, reconhecimento e resolução.
- `hemodialysis_session_live_snapshots` guarda o estado vivo mais recente e histórico leve da sessão.

## Regras Básicas

As regras sinalizam atenção operacional, não diagnóstico automático:

- PAS baixa ou elevada.
- PAD elevada.
- FC baixa ou alta.
- Temperatura de atenção e crítica.
- Glicemia baixa ou alta.
- Alarmes de máquina informados.
- Desvio de QB/QD/UF frente ao snapshot da prescrição dialítica aplicada.

## Board E Polling

O board em `/dialysis/monitoring/board` mostra salas, cadeiras, paciente, máquina, sinais recentes e alertas. A tela usa atualização periódica simples, sem WebSocket obrigatório.

## Simulação

Dados simulados são permitidos apenas em ambiente local/testing ou configuração explícita. Todo dado simulado recebe `source = simulated` e é auditado.

## Integrações

- Sessão HD: medições aparecem na sessão e no monitoramento.
- Prescrição dialítica: desvios comparam QB, QD e UF ao snapshot aplicado.
- Timeline: apenas alertas críticos e resoluções relevantes são registrados.
- Prontuário: encerramento da sessão inclui alertas críticos, medições críticas e desvios.
- Auditoria: acesso ao board, medição, alerta, resolução, descarte e simulação.
- Notificações: alertas críticos e desvios importantes.

## Limitações

TDMS real, WebSocket complexo, integração direta com máquina, IA clínica e cálculo clínico avançado ainda não foram implementados.
# Atualização Prompt 33

O monitoramento alimenta o Dashboard Sala HD por meio de `hemodialysis_session_live_snapshots` e `hemodialysis_monitoring_alerts`. O painel usa polling simples em `/dialysis/room-dashboard/data`; WebSocket e TDMS real seguem apenas preparados.
## Data Source Para Indicadores

Snapshots e medições alimentam médias de fluxo, UF acumulada e tempo efetivo em `DialysisIndicatorService`. Dados vindos de equipamento devem preservar `source`/`data_source` para rastreabilidade e cálculo posterior.
# Integração operacional

Alertas de monitoramento HD abertos são consolidados pelo Painel Operacional em Tempo Real, incluindo severidade, paciente, horário e origem.
