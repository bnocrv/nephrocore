# Diagnósticos NANDA na SAE

O NephroCore mantém um catálogo NANDA resumido para apoio à seleção de diagnósticos de enfermagem na SAE. O conteúdo inicial é autoral, sintético e voltado ao contexto de hemodiálise; não reproduz manuais comerciais.

## Catálogo

O catálogo organiza domínios, classes, diagnósticos e indicadores. Indicadores podem ser características definidoras, fatores relacionados, fatores de risco, populações de risco e condições associadas.

## Sugestões

`NandaSuggestionService` usa regras explícitas, sem IA generativa:

- evidência forte: `+40`
- evidência moderada: `+25`
- evidência fraca: `+10`
- risco crítico: `+30`
- recorrência: `+20`

Sugestões retornam diagnóstico, score, evidências, força e indicadores compatíveis.

## SAE

Diagnósticos SAE podem permanecer manuais ou ser vinculados ao catálogo NANDA. O vínculo registra indicadores selecionados, score, profissional e data/hora.

## Integração NIC

Diagnósticos NANDA confirmados alimentam sugestões NIC por mapeamentos institucionais em `nanda_nic_mappings`. A sugestão NIC é transparente, pontuada e precisa ser confirmada por profissional antes de virar prescrição de enfermagem.
