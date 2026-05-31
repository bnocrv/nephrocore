# Prescrições NIC na SAE

O NephroCore mantém um catálogo NIC institucional para apoiar prescrições e intervenções de enfermagem na SAE. O conteúdo inicial é autoral, resumido e focado em hemodiálise; não reproduz manuais comerciais.

## Catálogo

O módulo `app/Modules/NursingSAE/NIC` organiza domínios, classes, intervenções e atividades. Cada intervenção possui atividades com tipo, frequência padrão, turno padrão e exigência de checagem.

Rotas principais:

- `GET /nursing-sae/nic`
- `GET /nursing-sae/nic/data`
- `GET /nursing-sae/nic/{intervention}`

## NANDA para NIC

A tabela `nanda_nic_mappings` vincula diagnósticos NANDA a intervenções NIC com força `weak`, `moderate`, `strong` ou `primary`.

Mapeamentos iniciais incluem risco de infecção para controle de infecção e acesso vascular, volume de líquidos excessivo para controle de líquidos, risco de queda para prevenção de quedas e dor aguda para controle da dor.

## Sugestões

`NicSuggestionService` usa regras explícitas, sem IA generativa:

- mapeamento NANDA forte/primário: `+40`
- risco SAE alto/crítico: `+30`
- evento crítico/intercorrência: `+25`
- recorrência: `+20`
- alerta ativo: `+15`
- contexto HD compatível: `+10`

As sugestões retornam intervenção, score, força, evidências, diagnóstico NANDA relacionado e atividades recomendadas.

## Prescrição e Checklist

Prescrições finais continuam em `nursing_prescriptions`. O vínculo opcional com NIC fica em `nursing_prescription_nic_links`.

Ao confirmar uma intervenção NIC, as atividades selecionadas geram itens em `nursing_intervention_checks` com atividade, frequência, turno, responsável, horário previsto e rastreabilidade de execução.

Nada é executado automaticamente: a criação da prescrição NIC exige usuário habilitado e confirmação profissional.

## Auditoria

Eventos registrados:

- `nursing_sae.nic_catalog_viewed`
- `nursing_sae.nic_intervention_viewed`
- `nursing_sae.nic_suggestions_viewed`
- `nursing_sae.nic_prescription_created`
- `nursing_sae.nic_link_created`
- `nursing_sae.nic_link_removed`
- `nursing_sae.nic_checklist_generated`
