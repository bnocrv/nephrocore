# Farmácia Clínica Enterprise

O módulo de farmácia clínica integra revisão farmacêutica, dispensação por lote, intervenção, conciliação medicamentosa, estoque, prontuário e rastreabilidade.

## Revisão Farmacêutica

Ao finalizar uma prescrição médica, o sistema cria uma revisão pendente. A validação preparada identifica alertas simples de alergia, duplicidade, dose ausente e estoque indisponível. Alertas críticos geram intervenção farmacêutica e notificação.

## Dispensação

A dispensação pode estar vinculada a prescrição ou sessão de hemodiálise. A baixa usa lote disponível por FEFO quando nenhum lote é informado e bloqueia lote vencido, em quarentena, esgotado ou em recall pelas regras do estoque.

## Lotes e Rastreabilidade

Ao dispensar, é criado movimento de consumo no estoque com `patient_id`, `hemodialysis_session_id`, item, lote, quantidade e referência ao item de dispensação. O trace event do lote recebe os metadados farmacêuticos.

## Intervenções

Intervenções farmacêuticas são registradas no prontuário e timeline, com tipo, severidade, recomendação e desfecho. Elas não substituem decisão clínica médica.

## Conciliação

Conciliações documentam medicamentos domiciliares, prescrição atual, divergências e condutas. Ao concluir, geram entrada no prontuário, timeline e notificação se houver divergência.

## Integrações

- Prescrição: finalização cria revisão.
- Estoque: dispensação baixa lote; devolução retorna saldo; descarte exige justificativa.
- HD: dispensação pode carregar sessão e rastrear paciente/sessão.
- Auditoria: eventos de revisão, intervenção, dispensação, lote, entrega, devolução, descarte e conciliação.
- RBAC: farmacêutico possui o fluxo completo; auditor apenas consulta.

## Limitações Atuais

Alertas de interação são preparados por duplicidade simples. Bases externas de interação medicamentosa e decisão clínica automatizada complexa devem ser integradas em etapa posterior.
# Atualização Prompt 52

Dispensação farmacêutica usa `InventoryMovementService` e fica bloqueada quando o lote está vencido, em recall, em quarentena ou com safety block ativo.
# Consumo medicamentoso

Medicamentos dispensados podem ser vinculados a consumo clínico por paciente, prescrição ou sessão HD. A confirmação respeita lote, FEFO, bloqueios sanitários e auditoria reforçada para itens controlados.
