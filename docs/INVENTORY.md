# Estoque Enterprise

O módulo de estoque usa tabelas `inventory_*` para controlar itens, lotes, locais, movimentos, transferências, inventário físico e consumo assistencial.

## Itens, Lotes E Locais

- Itens ficam em `inventory_items` e podem ser medicamentos, materiais hospitalares, insumos HD, limpeza, escritório, peças ou outros.
- Lotes ficam em `inventory_batches`, com validade, fornecedor, local, saldo disponível, reservado e status.
- Rastreabilidade sanitária por lote fica em `inventory_batch_trace_events`, com integração automática em movimentações, consumo HD, recall, quarentena, liberação e descarte. Detalhes em [INVENTORY_TRACEABILITY.md](INVENTORY_TRACEABILITY.md).
- Locais ficam em `inventory_locations`: almoxarifado, farmácia, sala HD, posto de enfermagem, carrinho de emergência, quarentena ou descarte.

## Movimentos

Movimentos são imutáveis. Correções devem ser novos movimentos de ajuste. Tipos suportados: entrada, saída, transferência, ajuste positivo/negativo, consumo, devolução, descarte, perda, reserva e liberação de reserva.

## FEFO E Saldo

Saídas sem lote explícito priorizam FEFO, usando primeiro o lote com validade mais próxima. O serviço bloqueia saldo negativo e bloqueia consumo de lote vencido sem override autorizado.

## Alertas

O `InventoryAlertService` detecta estoque baixo, lote vencido e lote próximo do vencimento. Estoque baixo notifica usuários com `inventory_alerts.view` sem gerar excesso por deduplicação do serviço de notificações.

## Transferências E Inventário

Transferências passam por solicitação, aprovação, conclusão ou cancelamento. Inventário físico registra esperado, contado e diferença; ajustes exigem justificativa.

## Consumo HD

`InventoryConsumptionService` registra consumo com `patient_id` e `hemodialysis_session_id`, gerando movimento `consumption`, auditável e rastreável.

## Medicamentos Controlados

Itens controlados exigem `inventory_controlled_items.manage` para atualização e geram auditoria crítica em movimentações sensíveis.

## Auditoria

Eventos principais: `inventory.item_created`, `inventory.item_updated`, `inventory.batch_created`, `inventory.movement_*`, `inventory.transfer_*`, `inventory.count_created` e `inventory.count_adjusted`.

## Permissões

Há permissões granulares para dashboard, itens, lotes, movimentos, transferências, inventário, alertas e controlados. Auditor visualiza; perfis operacionais recebem apenas ações compatíveis.

## Limitações Atuais

Disponibilidade em prescrições é consultiva. Não há bloqueio automático de prescrição por falta de estoque.
# Integração com Compras

O recebimento de compras agora é uma origem oficial de entrada de estoque. Ao lançar um recebimento, o sistema cria ou reutiliza o lote do fornecedor, executa movimento `entry`, atualiza saldo e preserva metadados do documento fiscal no movimento e no evento de rastreabilidade.
# Farmácia Clínica

Dispensações farmacêuticas consomem estoque por lote disponível, com validação de validade, quarentena, saldo e recall. Devoluções retornam saldo ao lote e perdas/descarte exigem justificativa.
# Atualização Prompt 52

O estoque agora possui controle sanitário avançado em `docs/INVENTORY_SAFETY_RECALL.md`, com alertas de validade, bloqueios ativos, recall, descarte auditado e integração com movimentações.
# Integração com consumo por paciente

O módulo de consumo por sessão e paciente usa o `InventoryMovementService` para baixa `consumption`, devolução `return` e perda `loss`. A seleção FEFO, bloqueios por validade/quarentena/recall, validação de saldo negativo e geração de trace events permanecem centralizadas no estoque.

# Custo operacional financeiro

Consumos rastreados podem alimentar categorias financeiras de insumos na DRE, mantendo custo clínico separado de pagamentos e conciliações bancárias.
# Integração financeira estratégica

O custo por sessão HD utiliza consumo real confirmado por paciente e sessão quando disponível.
