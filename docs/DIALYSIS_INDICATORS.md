# Indicadores Dialíticos Inteligentes

## Objetivo

O módulo calcula, persiste e apresenta indicadores de adequação terapêutica por sessão de hemodiálise, com foco em Kt/V, URR, ultrafiltração, tempo efetivo, eficiência operacional e tendências por paciente. Os resultados apoiam a equipe clínica, mas não substituem avaliação médica.

## Fórmulas

- Kt/V Daugirdas II: `-ln(R - 0,008*t) + (4 - 3,5*R) * UF/W`, onde `R = BUN pós/BUN pré`, `t` é o tempo em horas, `UF` em litros e `W` é o peso pós-diálise em kg. Referência implementada em código: Daugirdas JT, segunda geração de estimativa logarítmica single-pool.
- URR: `(1 - BUN pós/BUN pré) * 100`. Meta operacional padrão: `>= 65%`.
- Kt/V estimado por URR: `0,026 * URR - 1,46`, usado apenas como estimativa simplificada quando aplicável.
- UF total: diferença entre peso pré e pós, assumindo `1 kg ~= 1 litro`.
- UF rate: `UF total / horas de sessão`. Limite de segurança configurado: `13 ml/h/kg`.
- Eficiência de tempo: `tempo efetivo / tempo prescrito * 100`.

## Cálculo E Persistência

`DialysisIndicatorService` coleta dados da sessão, prescrição aplicada, pesos, snapshots e medições. O cálculo suporta dados parciais: sem BUN pré/pós o sistema ainda calcula UF, tempo e completude, marcando o status como parcial ou não calculado.

Os resultados ficam em `dialysis_session_indicators`, com `formula_used`, `warnings`, `data_completeness_percent`, `calculated_by` e `data_source`.

## Score

`AdequacyScoreCalculator` pondera Kt/V 40%, URR 20%, UF 20% e tempo 20%. Quando um bloco não existe, o score é normalizado pelo peso disponível. O status global pode ser `adequate`, `borderline`, `inadequate`, `partial` ou `not_calculated`.

## Tendências

`PatientDialysisTrendService` calcula janelas `last_3_sessions`, `last_6_sessions`, `last_month`, `last_3_months` e `last_6_months`. A tendência usa comparação simples entre metade inicial e final dos valores; não há ML ou predição.

## Automação

`HemodialysisSessionObserver` dispara `CalculateSessionIndicatorsJob` quando a sessão muda para `completed` ou quando peso pós é registrado, desde que `dialysis_indicators_auto_calculate_on_close` esteja ativo. Após o cálculo, `RecalculatePatientTrendJob` atualiza tendências.

## Alertas E Eventos Críticos

`DialysisIndicatorAlertService` cria evento crítico `dialysis_inadequacy` quando Kt/V `< 0,8`, URR `< 50%` ou UF rate excede `13 ml/h/kg`. O serviço evita duplicidade por sessão e notifica perfis com permissão clínica.

## Permissões

- `dialysis_indicators.view`
- `dialysis_indicators.calculate`
- `dialysis_indicators.input_lab_data`
- `dialysis_indicators.view_trends`
- `dialysis_indicators.view_adequacy_report`
- `dialysis_indicators.export_report`
- `dialysis_indicators.recalculate`

## Auditoria

São auditados: cálculo, recálculo manual, inserção de dados laboratoriais sem valores sensíveis, exportação de relatório, acesso ao painel do paciente e geração de evento crítico. Observers individuais não geram spam.

## TDMS E Equipamentos

A coluna `data_source` aceita `equipment_integration` e o serviço recebe inputs externos. O repositório atual não possui `EquipmentDataApplicatorService`; por isso a integração real de TDMS permanece preparada, sem implementação artificial.

## Limitações

Os cálculos dependem da qualidade do BUN pré/pós e dos pesos informados. Dados de equipamento podem variar conforme calibração. O módulo não certifica cálculo regulatório, não integra laboratório externo e não executa modelos preditivos.
