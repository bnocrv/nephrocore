# Prontuário Eletrônico

O prontuário eletrônico centraliza registros clínicos estruturados e serve como base para evoluções, prescrições futuras, exames futuros e assinatura digital futura.

Eventos da timeline avançada podem se vincular ao prontuário, episódio e entrada clínica por `medical_record_id`, `episode_id` e `medical_record_entry_id`, preservando RBAC antes de exibir links.

## Evoluções SOAP

Evoluções SOAP finalizadas criam entradas em `medical_record_entries` com:

- `category = medical`
- `entry_type = clinical_note`
- `status = finalized`
- `is_signed = false`

Evoluções finalizadas não são sobrescritas. Correções formais geram novo registro vinculado ao original.

## Evoluções Multidisciplinares

Notas multidisciplinares finalizadas criam entradas em `medical_record_entries` com `category = multidisciplinary`. Enfermagem usa `entry_type = nursing_note`; demais disciplinas usam `clinical_note`.

## Prescrições Médicas

Prescrições finalizadas criam entradas em `medical_record_entries` com `category = medical` e `entry_type = prescription_preparation`, contendo resumo dos itens prescritos e instruções gerais.

## Diagnósticos

Diagnósticos CID/CIAP ficam em `patient_diagnoses` e podem se vincular ao prontuário, episódio, SOAP e comorbidade. O prontuário passa a ter diagnóstico principal, base nefrológica, hipóteses e alertas diagnósticos como camada clínica estruturada.
# Atualização: exames

Solicitações de exames enviadas criam entrada no prontuário com categoria `medical` e tipo `preparation`. Resultados críticos criam entrada `clinical_note`, preservando vínculo com `exam_request_id` nos metadados.

# Atualização: assinatura digital

Entradas de prontuário e registros clínicos podem ser preparados para assinatura digital. Ao assinar, o registro recebe metadados de assinatura e, quando a tabela possui `is_signed`, fica marcado como assinado para bloquear alteração direta.
# Prescrição Dialítica

Ao finalizar uma prescrição dialítica, o NephroCore cria entrada no prontuário com resumo técnico de duração, fluxos, banho e anticoagulação. Prescrições ativas não são sobrescritas; mudanças clínicas devem ocorrer por nova versão.
# Checklists de Enfermagem

Execuções de checklist vinculadas a paciente registram eventos na timeline e compõem a rastreabilidade do prontuário. O conteúdo não substitui evolução profissional; ele complementa o histórico assistencial com status, assinatura e bloqueios.

# Agenda Médica

Consultas iniciadas criam episódio assistencial no prontuário eletrônico. Consultas finalizadas registram entrada resumida e mantêm link operacional para evolução SOAP.
# Integração com profissionais

Assinaturas de registros por usuários vinculados a um perfil profissional validam status, conselho e capacidade `can_sign_records` na unidade.
# Entradas de Farmácia Clínica

Intervenções farmacêuticas, dispensações clínicas relevantes e conciliações concluídas geram entradas no prontuário eletrônico com metadados de paciente, prescrição, lote e unidade.
