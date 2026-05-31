# Histórico Clínico Consolidado

O módulo de timeline consolida eventos clínicos, administrativos, documentais, financeiros e operacionais do paciente em uma linha cronológica única.

## Timeline Avançada

A experiência avançada está documentada em `docs/ADVANCED_PATIENT_TIMELINE.md`. Ela adiciona filtros inteligentes, agrupamentos, modos compacto/detalhado/linha de cuidado, revisão clínica, sinalização de atenção, exportação, impressão e controle granular de visibilidade no portal.

## Arquitetura

- Tabela: `patient_timeline_events`
- Model: `PatientTimelineEvent`
- Services: `PatientTimelineService`, `PatientTimelineQueryService`, `PatientClinicalSummaryService`

Cada evento pertence a paciente e unidade, pode apontar para uma origem polimórfica (`source_type/source_id`) e possui categoria, tipo, severidade e visibilidade.

## Eventos Automáticos

São registrados a partir de pacientes, convênios e documentos: paciente cadastrado, atualizado, desativado, transferido e óbito; convênio vinculado, atualizado e principal alterado; documento enviado, aprovado, rejeitado e vencido.

## Eventos Manuais

Usuários autorizados podem registrar observações clínicas, enfermagem, administrativas, alertas importantes e ocorrências operacionais.

## Visibilidade

- `normal`: visível para quem possui `patient_timeline.view`
- `restricted`: exige `patient_timeline.view_restricted`
- `confidential`: exige `patient_timeline.view_confidential`

## Auditoria e LGPD

Criação, atualização, remoção, fixar/desafixar, visualização restrita e confidencial são auditadas com `patient_id`, `timeline_event_id`, categoria, severidade, visibilidade e unidade.

## Contatos do Paciente

Alterações em contatos familiares e responsáveis geram eventos automáticos restritos: criação, atualização, troca de contato principal, desativação e alterações críticas de autorização.

## Futuro

A estrutura está preparada para hemodiálise, SOAP, prescrições, exames, intercorrências e assinatura digital médica, sem implementar esses módulos neste prompt.
# Atualização: Condições Clínicas

A timeline recebe eventos automáticos quando condições clínicas, alergias e fatores de risco são criados, atualizados, resolvidos ou inativados. Alertas críticos, alergias anafiláticas e isolamento são registrados como eventos importantes/restritos.

# Atualização: Portal do Paciente

Eventos possuem visibilidade específica para portal. Apenas eventos `patient_visible = true` ou `is_patient_visible = true`, não confidenciais e dentro da janela de liberação aparecem em `/portal/timeline`.

# Atualização: Evolução SOAP

A timeline recebe eventos automáticos quando uma evolução SOAP é criada, finalizada, corrigida, cancelada ou quando um follow-up é definido. Eventos confidenciais usam visibilidade compatível com a confidencialidade da evolução.

# Atualização: Evolução Multidisciplinar

A timeline recebe eventos automáticos quando uma nota multidisciplinar é criada, finalizada, corrigida, cancelada ou quando um follow-up assistencial é definido.

# Atualização: Prescrição Médica

A timeline registra prescrição criada, finalizada, suspensa, cancelada, alertas clínicos relevantes e item de prescrição suspenso.
# Atualização: exames

O módulo de exames registra eventos automáticos para solicitação criada/enviada, resultado lançado, resultado crítico, revisão, upload de anexo e cancelamento.
# Eventos De Prescrição Dialítica

A timeline registra criação, finalização, ativação, substituição, cancelamento, aplicação na sessão HD e override justificado de prescrição dialítica.
