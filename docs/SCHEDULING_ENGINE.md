# Motor Inteligente de Agendamentos

O módulo `App\Modules\Scheduling` centraliza validações determinísticas para agenda médica, agenda operacional HD e escalas profissionais.

## Conceitos

- Regras ficam em `scheduling_rules` e apontam para classes concretas pelo campo `code`.
- Execuções são registradas em `scheduling_rule_executions`.
- Conflitos são persistidos em `scheduling_conflicts`, com severidade, status e justificativa de resolução.
- Sugestões ficam em `scheduling_suggestions`, pontuadas por score.
- Overrides exigem `scheduling_conflicts.override`, justificativa e auditoria.

## Contextos

- `medical_appointment`
- `hemodialysis_schedule`
- `hemodialysis_session`
- `professional_roster`
- `room`, `station`, `machine`, `patient`, `unit`

## Regras Iniciais

- Disponibilidade profissional.
- Sobreposição profissional.
- Sobreposição de paciente.
- Disponibilidade de sala, cadeira e máquina HD.
- Prescrição dialítica atual.
- Acesso vascular informado.
- Bloqueios operacionais.
- Limite de carga horária.
- Conflitos de recorrência.

## Integrações

- `MedicalAppointmentService` executa o motor antes de criar ou alterar consulta.
- `HemodialysisScheduleConflictService` executa o motor antes de alocar cadeira, máquina e paciente.
- `ProfessionalRosterShiftService` executa o motor antes de criar ou alterar plantões.

## Auditoria e Notificações

Eventos auditados:

- `scheduling.engine_executed`
- `scheduling.conflict_created`
- `scheduling.conflict_resolved`
- `scheduling.conflict_ignored`
- `scheduling.conflict_overridden`
- `scheduling.suggestion_accepted`
- `scheduling.suggestion_rejected`

Conflitos críticos e overrides notificam usuários com permissão `scheduling_conflicts.view`.

## Permissões

Master e administrador possuem todas. Médicos e enfermagem avaliam, visualizam conflitos e decidem sugestões. Operador pode resolver conflitos operacionais. Auditor apenas visualiza.

## Limitações Atuais

As sugestões iniciais são determinísticas e simples, baseadas em deslocamentos de horário. O motor já é auditável e extensível para regras com calendários, feriados e otimização por capacidade.
# Painel operacional

Conflitos abertos do motor de agenda entram nos KPIs, alertas agregados e fluxo de pendências do Painel Operacional em Tempo Real.
