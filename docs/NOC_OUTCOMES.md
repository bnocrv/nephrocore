# Resultados NOC

O módulo NOC registra resultados assistenciais mensuráveis para acompanhar a evolução do paciente a partir de diagnósticos de enfermagem, intervenções NIC/prescrições e sessões de hemodiálise.

## Estrutura

- `nursing_outcomes`: catálogo de resultados NOC.
- `nursing_outcome_indicators`: indicadores mensuráveis com escala configurável.
- `patient_nursing_outcomes`: vínculo do resultado ao paciente, diagnóstico, intervenção e sessão HD.
- `patient_nursing_outcome_evaluations`: avaliações periódicas com score, comparação anterior e status de progresso.

## Enums

- `NursingOutcomeStatus`: ativo, atingido, parcialmente atingido, não atingido, suspenso e cancelado.
- `NursingOutcomeProgressStatus`: melhorou, estável, piorou, atingido e não avaliável.

## Serviços

- `NursingOutcomeService`: cria e atualiza resultados NOC e indicadores.
- `PatientNursingOutcomeService`: vincula resultados ao paciente, define metas, marca resultados como atingidos e gera resumo assistencial.
- `NursingOutcomeEvaluationService`: registra avaliações, valida escala do indicador, atualiza score atual, registra timeline e audita piora relevante.
- `NursingOutcomeProgressService`: calcula status de progresso, status final e resumo antes/depois.
- `NursingOutcomeSearchService`: pesquisa catálogo, lista resultados por paciente e consolida dashboard assistencial.

## Regras Implementadas

- Todo resultado de paciente exige `patient_id` e `unit_id`.
- O vínculo com diagnóstico NANDA ocorre por `nursing_diagnosis_id`.
- O vínculo com intervenção NIC usa `nursing_intervention_id`, apontando para a prescrição de enfermagem (`nursing_prescriptions`).
- O vínculo com sessão HD usa `session_id`.
- Avaliações validam a escala do indicador selecionado.
- Cada avaliação atualiza `current_score` e registra progresso.
- Resultados atingidos recebem `achieved_at`.
- Piora gera auditoria de atenção e evento automático na timeline.
