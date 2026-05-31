# SAE Enterprise

O módulo `NursingSAE` implementa a Sistematização da Assistência de Enfermagem integrada à operação de hemodiálise.

## Fluxo Obrigatório

1. Histórico de enfermagem
2. Diagnóstico
3. Plano de cuidados
4. Prescrição de enfermagem
5. Implementação por checagem
6. Evolução
7. Avaliação de resultados e riscos

O fechamento é bloqueado sem histórico, ao menos um diagnóstico, ao menos um plano de cuidado e evolução final do tipo `discharge`.

## Integrações

- Paciente e prontuário: vínculo por `patient_id`.
- Sessão HD: vínculo opcional por `session_id`.
- Dashboard Sala HD: payload das estações inclui SAE aberta, pendências, riscos alto/crítico, checagens atrasadas e última evolução.
- Protocolos clínicos: recomendações podem apontar `task_type` de enfermagem, revisão de risco ou necessidade de evolução.
- Auditoria: todos os passos usam `AuditLogger`.
- RBAC e multiunidade: policies e escopos por unidade ativa.

## Rotas

`/nursing-sae`, `/nursing-sae/dashboard`, `/nursing-sae/{record}` e endpoints de histórico, diagnósticos, planos, prescrições, checagens, evoluções, riscos e fechamento.

## NANDA

A SAE integra catálogo NANDA em `/nursing-sae/nanda`, sugestões por contexto em `/nursing-sae/{record}/nanda-suggestions` e vínculo auditável entre diagnóstico SAE e diagnóstico NANDA.

## NIC

A SAE integra catálogo NIC em `/nursing-sae/nic`, sugestões por NANDA/contexto em `/nursing-sae/{record}/nic-suggestions` e prescrição baseada em NIC por `/nursing-sae/{record}/prescriptions/nic`.

As atividades NIC selecionadas geram checagens em `nursing_intervention_checks`, mantendo frequência, turno, responsável e rastreabilidade sem executar cuidado automaticamente.
