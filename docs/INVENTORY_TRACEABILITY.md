# Rastreabilidade por lote

O módulo de rastreabilidade registra a linha do tempo sanitária de cada lote em `inventory_batch_trace_events`, incluindo entrada, transferência, reserva, consumo, ajuste, quarentena, liberação, descarte, perda e recall.

## Recall e bloqueios

Recalls ficam em `inventory_batch_recalls` e seus lotes afetados em `inventory_batch_recall_items`.

- Lote com recall aberto não pode ser consumido nem transferido.
- Lote em quarentena ou bloqueado não pode ser consumido nem transferido.
- Lote descartado fica esgotado e não pode retornar ao estoque.
- Consumo em sessão HD grava paciente e sessão no rastro do lote.

## Relatórios

`inventory_batch_trace_reports` guarda relatórios gerados para dossiê de lote, exposição de pacientes, recall, locais e consumo. O serviço `InventoryBatchAnvisaReportService` monta um dossiê com eventos, locais, recalls, pacientes e sessões expostas.

## Permissões

As permissões granulares são `inventory_traceability.*` e `inventory_recalls.*`. Gestor de estoque, master e administrador recebem acesso completo; enfermagem e médicos podem ver rastreabilidade e exposição; operadores visualizam; auditor visualiza, gera relatórios e consulta exposição.
# Rastreabilidade de Compras

Entradas provenientes de recebimento de compra geram evento `received` com `supplier_id`, `document_number`, `purchase_order_id`, `purchase_receipt_id`, quantidade e custo unitário. Lotes vencidos no recebimento são bloqueados em quarentena.
# Rastreabilidade Farmacêutica

Cada item dispensado gera movimento de consumo e evento de rastreabilidade contendo paciente, sessão HD quando aplicável, item, lote, quantidade e referência ao item de dispensação.
# Atualização Prompt 52

Rastreabilidade passa a registrar também bloqueio, quarentena, liberação, recall, encerramento de recall e descarte sanitário a partir dos serviços de safety.
# Consumo rastreado

Todo consumo confirmado por paciente gera movimento de estoque e trace event do lote com `patient_id`, `hemodialysis_session_id` quando aplicável, item, lote e quantidade.
