# Gestão de profissionais

O módulo administrativo separa o profissional assistencial do usuário interno. Um profissional pode existir sem acesso ao sistema; quando possui acesso, `healthcare_professionals.user_id` aponta para `users.id`.

## Estrutura

- `healthcare_professionals`: identidade, tipo, status, conselho e especialidade principal.
- `professional_specialties`: especialidades adicionais reconhecidas ou internas.
- `professional_unit_assignments`: vínculo temporal por unidade e capacidades de atender, prescrever, assinar e gerenciar HD.
- `professional_team_members`: composição de equipes multidisciplinares por unidade.

## Regras clínicas

Médicos exigem CRM; enfermagem exige COREN; as demais categorias regulamentadas usam seu conselho correspondente. Agenda, prescrição e assinatura mantêm compatibilidade com usuários legados, mas passam a validar vínculo ativo e capacidade quando há perfil profissional vinculado.

Agenda preserva `professional_user_id` e aceita `professional_id`. Sessões HD preservam responsáveis por usuário e recebem referências profissionais para médico, enfermeiro e técnico responsáveis.

## Auditoria e notificações

Models usam `Auditable`. Os services registram eventos explícitos para cadastro, edição, vínculo com usuário, unidade, especialidade e equipe. Há avisos para suspensão e ausência de conselho quando aplicável ao cadastro.

## Limitações atuais

A disponibilidade clínica reutiliza a agenda médica existente. Escalas avançadas por turno e notificações agendadas de vínculo vencendo devem ser executadas futuramente por job periódico.

Escalas e plantões estão documentados em `docs/PROFESSIONAL_ROSTERS.md`.
