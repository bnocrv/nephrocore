# Financeiro Enterprise

O módulo financeiro enterprise centraliza contas financeiras, transações, fluxo de caixa, DRE e fechamento mensal.

## Contas, receitas e despesas

`financial_accounts` guardam saldos por conta. `financial_transactions` prepara contas a pagar, receber, folha, reembolso, transferência e ajuste. Receitas e despesas exigem centro de custo para manter DRE e indicadores consistentes.

## Fluxo de caixa

Pagamentos e recebimentos sempre passam pelo `FinancialCashFlowService`. Esse serviço cria `financial_cash_flows` e só então atualiza o saldo da conta. Transação cancelada não altera saldo.

## DRE e fechamento

A DRE simplificada usa transações pagas e válidas, separando receita bruta, despesas operacionais, insumos, folha, impostos e lucro líquido. O fechamento mensal gera snapshot com metadata de congelamento.

## Integrações

Compras podem referenciar transações futuras por `reference_type/reference_id`. Consumo por paciente/sessão alimenta custo operacional via categorias de insumos. Pacientes podem ser vinculados a recebíveis futuros sem implementar faturamento completo.

## Auditoria e permissões

Eventos auditados incluem criação/alteração de transação, pagamento, recebimento, cancelamento, cash flow, DRE e fechamento. Permissões ficam em `financial.*`, `financial_transactions.*`, `financial_accounts.*`, `financial_dre.*` e `financial_closing.execute`.

## Limitações atuais

A conciliação bancária é preparada por fluxo e conta, ainda sem importação OFX/CNAB. A integração automática com pedidos aprovados fica preparada por referência, mas não dispara contas a pagar automaticamente.

## Previsão SUS

O módulo SUS expõe receita estimada por competência e valor potencialmente glosado sem gerar movimentação bancária. A integração financeira real permanece preparada para uma etapa posterior.

## Previsão de convênios

Lotes TISS preparados consolidam valores faturados e glosados para futura criação controlada de contas a receber, sem conciliação bancária automática.
# Relatórios estratégicos

O módulo financeiro agora possui relatórios gerenciais, KPIs históricos, análises por competência e exportações privadas. Consulte [FINANCIAL_REPORTS.md](FINANCIAL_REPORTS.md).
