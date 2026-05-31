# Agenda Operacional de Hemodiálise

## Visão geral

A agenda HD organiza turnos, escalas semanais, cadeiras, máquinas, ocorrências e bloqueios por unidade. A tela principal fica em `/dialysis/schedule`, o mapa em `/dialysis/schedule/board` e a capacidade em `/dialysis/schedule/capacity`.

## Domínio

- `hemodialysis_shifts`: turnos operacionais compatíveis com o código de turno das sessões.
- `hemodialysis_schedule_templates`: recorrências por paciente, com sugestão de prescrição e acesso vascular.
- `hemodialysis_schedule_slots`: alocações semanais ou pontuais de sala, cadeira e máquina.
- `hemodialysis_schedule_occurrences`: agenda materializada por data.
- `hemodialysis_schedule_blocks`: indisponibilidade de sala, cadeira, máquina ou turno.

## Segurança operacional

O serviço de conflitos impede duas ocorrências na mesma cadeira, reutilização da mesma máquina, duas sessões do paciente no turno e uso de recurso bloqueado. Encaixes urgentes exigem justificativa. Cancelamentos exigem motivo.

Uma ocorrência confirmada gera no máximo uma sessão HD. A sessão recebe paciente, sala, cadeira, máquina, turno operacional, prescrição disponível e acesso vascular informado. Quando há prescrição atual, ela é aplicada pelo fluxo já existente de snapshot da sessão.

## Timeline, auditoria e notificações

São registrados eventos para escala fixa, ocorrência, confirmação, geração de sessão, cancelamento, reagendamento, encaixe urgente e bloqueio. As notificações são limitadas a mudanças operacionais relevantes.

## Permissões

As permissões usam os prefixos `hemodialysis_schedule`, `hemodialysis_shifts` e `hemodialysis_schedule_blocks`. Administradores gerenciam tudo; enfermagem confirma e gera sessão; operadores gerenciam agenda; médicos e auditores têm leitura conforme RBAC.

## Limitações atuais

O projeto já carregava `vascular_access_id` como referência externa sem tabela própria. A agenda preserva esse contrato. A timeline e a geração de sessão estão integradas; a sobreposição visual de ocorrências confirmadas no dashboard ao vivo da sala permanece baseada na geração da sessão.
# Integração com escalas profissionais

A operação HD pode consultar cobertura por setor, equipe escalada e profissionais responsáveis através de `ProfessionalRosterDashboardService`.
# Integração com Motor de Agendamentos

A agenda operacional HD chama o motor no contexto `hemodialysis_schedule` antes de validar cadeira, máquina, paciente, prescrição, acesso vascular e bloqueios operacionais. O fluxo antigo de conflito permanece ativo como validação local complementar.
