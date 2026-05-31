# Consumo por sessão e paciente

O módulo de consumo registra materiais, medicamentos e insumos usados por paciente, sessão HD, procedimento, atendimento ou administração medicamentosa.

## Fluxo

- O consumo nasce como rascunho/preparado.
- Itens são validados contra saldo disponível antes de entrar no consumo.
- A confirmação chama o serviço de movimentação de estoque com `movement_type=consumption`.
- O estoque seleciona FEFO quando o lote não é informado.
- O serviço de estoque bloqueia lote vencido, em quarentena, bloqueado, sem saldo ou com recall aberto.
- Cada baixa gera movimento de estoque, trace event de lote, auditoria e evento de timeline clínica.

## Devolução e perda

Devoluções geram movimento `return` e recompõem o lote. Perdas exigem justificativa e geram movimento `loss`, auditoria de severidade maior e timeline com atenção operacional.

## Protocolos

Protocolos preparam itens esperados para HD padrão, curativo de cateter, punção de FAV, kit de emergência e fluxos customizados. Eles não baixam estoque automaticamente; a baixa só ocorre após confirmação autorizada.

## Permissões

Permissões principais:

- `patient_consumptions.view`
- `patient_consumptions.create`
- `patient_consumptions.update`
- `patient_consumptions.confirm`
- `patient_consumptions.cancel`
- `patient_consumptions.return`
- `patient_consumptions.waste`
- `patient_consumptions.dashboard`
- `patient_consumption_protocols.view`
- `patient_consumption_protocols.manage`

## Limitações atuais

A interface inicial permite um item por criação rápida. O backend aceita múltiplos itens, protocolo e FEFO completo. A expansão natural é uma tela dinâmica para múltiplos itens com disponibilidade por lote em tempo real.
