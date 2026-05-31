# Agenda Médica Inteligente

O módulo organiza consultas médicas por unidade, profissional e paciente, com disponibilidade, bloqueios, status assistencial, prontuário, timeline, auditoria e dashboard.

## Agenda e Disponibilidade

- `medical_appointment_schedules` define agenda ativa do profissional, duração padrão, horário de início/fim e dias da semana.
- `MedicalAppointmentAvailabilityService` calcula slots disponíveis por profissional/data.
- Consultas fora de agenda ativa são bloqueadas, exceto encaixes urgentes justificados.

## Bloqueios

- `medical_appointment_blocks` impede agendamento no intervalo informado.
- Bloqueio pode ser da unidade inteira ou de profissional específico.
- Tipos: indisponível, reunião, férias, procedimento, manutenção e outro.

## Consultas e Status

- `medical_appointments` registra paciente, profissional, tipo, prioridade, horário, status e vínculos com prontuário.
- Status: agendada, confirmada, check-in, em atendimento, concluída, cancelada, falta e reagendada.
- Cancelamento exige motivo.
- Reagendamento mantém `rescheduled_from_id`.

## Encaixes

Consulta urgente pode ocupar horário conflitante quando houver justificativa em `reason`. Bloqueios de agenda continuam impedindo o agendamento.

## Integração com Prontuário

Ao iniciar atendimento, o sistema cria ou reutiliza prontuário eletrônico aberto e cria `MedicalRecordEpisode`. Ao finalizar, cria `MedicalRecordEntry` resumida e deixa link operacional para evolução SOAP.

## Timeline, Auditoria e Notificações

Eventos de agendamento, confirmação, check-in, início, conclusão, cancelamento, falta e reagendamento são registrados na timeline. Auditoria inclui `appointment_id`, `patient_id`, `professional_user_id`, `unit_id` e `status`. Notificações internas são emitidas para eventos relevantes sem envio excessivo.

## Permissões

Permissões `medical_appointments.*`, `medical_appointment_schedules.*` e `medical_appointment_blocks.*` controlam visualização, operação, status, reagendamento e gestão administrativa.

## Limitações Atuais

- Teleatendimento fica preparado como tipo de consulta, sem telemedicina real.
- Disponibilidade considera agenda semanal simples, bloqueios e conflitos.
- Regras clínicas permanecem sob decisão profissional.
# Integração com profissionais

A agenda preserva `professional_user_id` e aceita resolução por `professional_id`. Perfis profissionais vinculados somente podem ser agendados com status ativo, vínculo vigente na unidade e `can_attend_patients`.

Consultas também verificam conflito com plantões publicados do profissional.

# Integração com faturamento de convênios

Consultas concluídas podem originar uma guia de consulta no módulo `InsuranceBilling`. A geração exige vínculo paciente-convênio principal ativo na unidade e mantém referência estrutural à consulta de origem.
# Integração com Motor de Agendamentos

Antes de criar ou alterar horários de consulta, `MedicalAppointmentService` executa `SchedulingEngineService` no contexto `medical_appointment`. Conflitos bloqueantes impedem a gravação; warnings geram conflitos e sugestões auditáveis.
