# Compras Enterprise

O módulo de compras conecta qualificação de fornecedores, pedidos de compra, aprovação, recebimento físico e integração com estoque.

## Fluxo principal

1. O fornecedor recebe uma qualificação com status, risco e validade.
2. O pedido nasce como rascunho e pode ser enviado para aprovação.
3. A aprovação congela os itens aprovados e habilita recebimentos.
4. O recebimento lançado cria/atualiza lote, registra movimento `entry`, atualiza saldo e gera evento de rastreabilidade.
5. Item recebido vencido é marcado como quarentena e dispara alerta operacional.

## Controles

- Compra emergencial exige justificativa.
- Fornecedor suspenso bloqueia novos pedidos.
- Fornecedor sem qualificação aprovada gera alerta.
- Pedido recebido não pode ser cancelado sem processo de estorno.
- Recebimento acima do aprovado exige permissão `purchase_receipts.post`.

## Permissões

As permissões usam o prefixo `purchases`, `purchase_orders`, `purchase_receipts`, `supplier_qualifications` e `purchase_suggestions`. Administrador e gerente de estoque recebem o conjunto completo.
# Integração financeira

Pedidos aprovados podem preparar contas a pagar usando `financial_transactions.reference_type/reference_id`. A automação completa permanece opcional para evitar geração financeira sem validação administrativa.
