# Relatórios financeiros estratégicos

O módulo estratégico complementa o financeiro enterprise sem duplicar lançamentos. Ele lê transações, caixa, DRE, faturamento SUS, lotes TISS, glosas, consumo por paciente e sessões HD.

## Relatórios

As execuções são históricas e imutáveis. Uma nova geração cria uma nova linha em `financial_report_runs`.

- DRE avançada
- Fluxo de caixa projetado
- Contas a pagar e receber
- Receita por fonte pagadora
- Custo por sessão HD e paciente
- Impacto de glosas
- Centros de custo
- Comparativos mensal e anual
- Resumo estratégico

## KPIs e snapshots

`financial:generate-kpi-snapshots` calcula os KPIs do dia e preserva uma fotografia por unidade, data e código. O cálculo cobre receita, despesa, margem, custo HD, glosas, estoque consumido, vencidos, caixa projetado e variações mensais.

## Fontes reais

- `financial_transactions` e `financial_cash_flows`
- `sus_billings` e `sus_glosses`
- `insurance_billing_batches` e `insurance_billing_glosses`
- `patient_consumptions`, `patient_consumption_items` e `hemodialysis_sessions`

## Exportações

CSV e HTML são funcionais. `pdf_prepared` gera HTML visual preparado para renderização PDF. XLSX permanece preparado no enum para futura integração. Arquivos ficam no disco privado `local`; download ocorre somente pelo controller autorizado e auditado.

## Segurança e auditoria

Permissões separadas controlam visualização, geração, download, templates, KPIs, dashboard e análises sensíveis. São auditados geração, falha, exportação, download, snapshot e visualização do dashboard estratégico.

## Teste manual

```bash
php artisan migrate
php artisan db:seed --class=SecuritySeeder --force
php artisan db:seed --class=FinancialReportSeeder --force
php artisan financial:generate-kpi-snapshots
php artisan route:list --path=financial/reports
```

## Limitações atuais

- PDF permanece preparado como HTML visual até a escolha de um renderizador.
- XLSX permanece preparado para futura biblioteca de planilhas.
- Folha é apresentada a partir das categorias financeiras preparadas.
- Particular é inferido do recebido financeiro não atribuído a SUS ou convênios.
