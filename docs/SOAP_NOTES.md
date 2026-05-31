# Evolução Médica SOAP

O módulo de Evolução Médica SOAP registra evoluções médicas estruturadas dentro do prontuário eletrônico do paciente, sem implementar prescrição, exames completos ou assinatura digital ICP-Brasil.

## Integração Diagnóstica

A tela SOAP exibe diagnósticos ativos do paciente e permite acesso ao registro de hipótese diagnóstica. Diagnósticos podem referenciar `soap_note_id` para ligar hipótese, confirmação ou evolução diagnóstica à nota médica.

## Estrutura

- `medical_soap_notes`: registro principal da evolução.
- `electronic_medical_records`: prontuário eletrônico central, criado automaticamente quando ainda não existir.
- `medical_record_entries`: entrada consolidada criada ao finalizar uma evolução SOAP.
- `medical_record_episodes`: preparado para episódios clínicos futuros.

Campos SOAP: Subjetivo, Objetivo, Avaliação e Plano. Campos complementares incluem queixa principal, HDA, exame físico, hipóteses, impressão clínica, conduta e follow-up.

## Fluxo

1. Médico cria rascunho.
2. Rascunho pode ser editado.
3. Finalização exige Avaliação ou Plano.
4. Finalização gera `medical_record_entries`.
5. Evolução finalizada não é editada diretamente.
6. Correção cria novo registro vinculado em `correction_of_id`.
7. Cancelamento exige justificativa e mantém rastreabilidade.

## Confidencialidade

Níveis: Normal, Restrito e Confidencial. Registros confidenciais exigem `soap_notes.view_confidential` e geram auditoria específica quando acessados.

## Timeline

Eventos automáticos: evolução criada, evolução finalizada, correção registrada, cancelamento registrado e follow-up definido.

## Auditoria

Eventos auditados: `soap_notes.draft_created`, `soap_notes.updated`, `soap_notes.finalized`, `soap_notes.corrected`, `soap_notes.cancelled`, `soap_notes.confidential_accessed` e `soap_notes.update_blocked`.

O metadata registra identificadores e status sem expor conteúdo clínico sensível completo.

## Notificações

Notificações internas são geradas para evolução importante, alerta crítico, follow-up, confidencialidade e correção formal.

## RBAC

Permissões: `soap_notes.view`, `soap_notes.create`, `soap_notes.update`, `soap_notes.finalize`, `soap_notes.correct`, `soap_notes.cancel` e `soap_notes.view_confidential`.

Médicos têm o fluxo clínico completo. Enfermeiros, auditores e administradores visualizam conforme autorização. Operadores não criam evolução médica.

## Limitações Atuais

- Assinatura digital ainda não foi implementada.
- Prescrição eletrônica completa ainda não foi implementada.
- Exames laboratoriais completos ainda não foram implementados.
- Evolução multidisciplinar completa será módulo futuro.
