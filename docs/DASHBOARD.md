# Dashboard Executivo

## Estoque sanitário

O dashboard passa a exibir recalls abertos, lotes em quarentena/bloqueados, pacientes expostos, rastros incompletos e consumos de lotes vencidos com override.
O dashboard principal do NephroCore e entregue por uma arquitetura orientada a service, sem arrays extensos na camada Blade. A rota `/` chama `App\Modules\Core\Http\Controllers\DashboardController`, que delega a montagem dos dados para `App\Modules\Core\Services\DashboardOverviewService`.

## Service

`DashboardOverviewService` centraliza:

- `getExecutiveMetrics()`: indicadores executivos por permissão.
- `getOperationalStatus()`: status técnico com dados reais quando possível.
- `getClinicalSnapshot()`: estrutura preparada para indicadores clínicos futuros.
- `getSecuritySnapshot()`: usuários, sessões, masters e permissões críticas.
- `getModuleCardsForUser()`: mapa de módulos conforme RBAC.
- `getAlertsForUser()`: alertas por categoria e permissão.
- `getQuickActionsForUser()`: atalhos liberados ou marcados como "Em breve".

## Comportamento Por Perfil

- `master`: visão completa de governança, segurança, usuários, sessões, RBAC e módulos.
- `administrator`: visão administrativa e operacional.
- `doctor`: foco clínico, pacientes, prontuário e alertas assistenciais.
- `nurse`: foco em hemodiálise e operação de sala.
- `billing`: foco em faturamento, guias, convênios e glosas.
- `inventory_manager`: foco em estoque, lotes, validade e consumo.
- `auditor`: foco em compliance, segurança, sessões e RBAC.
- `operator`: visão operacional básica conforme permissões.

## Dados Reais

O dashboard usa dados reais para:

- usuários ativos e inativos;
- sessões administrativas ativas;
- quantidade de masters ativos;
- permissões críticas cadastradas;
- status da conexão com o banco;
- drivers de fila e cache;
- ambiente, timezone e horário do servidor.

## Dados Temporários

Indicadores clínicos, financeiros, HD e estoque ainda usam números mockados realistas. Eles são intencionalmente marcados como indicadores estruturais/preparatórios e ficam centralizados no service para substituição futura por queries ou read models.

## Componentes

Componentes específicos:

- `dashboard.executive-metric-card`
- `dashboard.operational-status-card`
- `dashboard.alert-item`
- `dashboard.module-progress-card`
- `dashboard.quick-action-card`
- `dashboard.profile-summary`

## Evolução Para Dados Reais

Quando os módulos forem implementados, substitua os dados mockados no `DashboardOverviewService` por agregadores específicos de módulo ou read models. A view não deve receber regra de negócio, apenas coleções já filtradas e autorizadas.
# Atualização: Notificações

O dashboard passou a exibir contagem real de notificações não lidas, status de comunicação SMTP/log e alertas operacionais derivados da configuração atual.

## Atualização: Pacientes

O dashboard usa contagens reais de pacientes ativos, inativos e novos cadastros quando a tabela `patients` está disponível.

## Atualização: Convênios

O dashboard inclui pacientes com convênio ativo, convênios expirando e operadoras ativas quando as tabelas de insurance estão disponíveis.

## Atualização: Documentos

O dashboard inclui documentos pendentes, vencidos, sensíveis e uploads recentes quando o usuário possui permissões documentais.

## Atualização: Timeline Clínica

O dashboard inclui eventos críticos recentes, pacientes com alertas e atividade da timeline quando o usuário possui `patient_timeline.view`.

A timeline avançada acrescenta métricas reais para eventos críticos em 24h, eventos exigindo atenção, eventos sem revisão, pacientes com timeline ativa recente e eventos liberados ao portal.

# Atualização: Estrutura HD

O dashboard passa a exibir métricas reais de estrutura HD: cadeiras totais, disponíveis, em manutenção, salas operacionais, isolamento disponível e taxa operacional preparada.

## Contatos e Responsáveis

Com `patient_contacts.view`, o dashboard exibe pacientes sem contato de emergência, pacientes sem responsável legal e contatos autorizados a receber informação clínica.
# Atualização: Indicadores Clínicos Permanentes

O dashboard passa a usar métricas reais do perfil clínico: pacientes críticos, alergias graves, pacientes em isolamento, anticoagulação registrada e riscos elevados. Esses dados vêm das tabelas `patient_clinical_conditions`, `patient_allergies` e `patient_risk_factors`.

# Atualização: Portal do Paciente

O dashboard interno inclui métricas de contas ativas do portal, convites pendentes e documentos liberados ao paciente.

# Atualização: Evolução SOAP

O dashboard executivo inclui métricas reais para evoluções médicas SOAP: evoluções recentes, rascunhos, follow-ups pendentes, evoluções importantes e evoluções confidenciais recentes.

# Atualização: Evolução Multidisciplinar

O dashboard inclui notas multidisciplinares recentes, rascunhos, follow-ups, notas importantes e disciplinas com atividade recente.

# Atualização: Prescrição Médica

O dashboard inclui prescrições recentes, prescrições com alerta, prescrições suspensas, prescrições finalizadas hoje e itens ativos.

# Atualização: Diagnósticos CID/CIAP

O dashboard inclui pacientes com diagnóstico crítico, diagnósticos confirmados recentes, hipóteses pendentes, bases nefrológicas e frequência diagnóstica estruturada.
# Atualização: exames

O dashboard clínico passa a consumir métricas reais de exames pendentes, resultados críticos, urgentes, resultados recentes e resultados aguardando revisão.

# Atualização: assinatura digital

O dashboard de compliance possui contadores para assinaturas pendentes, assinadas, rejeitadas e documentos assinados.

# Atualização: máquinas HD

O dashboard passa a incluir métricas reais de máquinas de hemodiálise quando as tabelas existem: máquinas totais, disponíveis, bloqueadas, manutenção vencida, calibração vencida, eventos técnicos críticos e máquinas preparadas para TDMS futuro.
# Indicadores De Prescrição Dialítica

O dashboard usa métricas reais de prescrição dialítica: pacientes com prescrição atual, prescrições expiradas, sessões sem prescrição aplicada, overrides recentes e prescrições exigindo revisão.

# Indicadores De Monitoramento HD

Foram adicionadas métricas reais para sessões monitoradas, alertas abertos, alertas críticos, desvios de prescrição, máquinas em alarme e pacientes em atenção.
# Atualização Prompt 33

O dashboard executivo passou a oferecer atalho para o Dashboard Sala HD, destacando ocupação HD em tempo real, alertas ativos e eventos críticos abertos por meio do módulo de diálise.
## Adequação Dialítica

O dashboard executivo inclui atalho para o relatório de adequação dialítica, com foco em Kt/V, URR, UF rate e pacientes em risco.
## Dashboard SAE

O dashboard SAE exibe SAEs abertas, pendentes, prescrições pendentes, checagens atrasadas, riscos altos/críticos, evoluções no turno e planos vencidos.

Também expõe contadores de diagnósticos NANDA ativos e diagnósticos SAE ainda sem vínculo NANDA.
## SAE NIC

O dashboard SAE inclui métricas para prescrições NIC ativas, checagens NIC pendentes, checagens NIC atrasadas e prescrições ativas sem vínculo NIC. Esses dados também ficam disponíveis para composição do dashboard operacional da sala HD.
# Métricas de Checklists de Enfermagem

O dashboard inclui contadores reais de checklists pendentes, bloqueados, falhas críticas, sessões aguardando checklist e checklists concluídos no turno atual.

# Métricas de Agenda Médica

O dashboard inclui consultas de hoje, consultas em atraso, check-ins aguardando, atendimentos em andamento, faltas recentes e encaixes urgentes.
# Métricas da agenda HD

O painel executivo inclui sessões agendadas no dia, encaixes urgentes e bloqueios operacionais vigentes.
# Métricas profissionais

O painel inclui profissionais ativos, médicos ativos, enfermagem ativa, profissionais restritos e vínculos vencendo em 30 dias.

Também inclui plantões do dia, profissionais em plantão, trocas pendentes, faltas recentes e carga horária semanal realizada.
# Métricas do Motor de Agendamentos

O dashboard executivo inclui conflitos abertos, conflitos críticos, sugestões pendentes e overrides recentes a partir das tabelas reais do módulo de agendamentos.
# Atualização operacional

O dashboard executivo inclui atalho e métrica para o Painel Operacional em Tempo Real, apontando para `operations.realtime-panel.index` quando o usuário possui `operations_realtime_panel.view`.

# Estoque

O dashboard executivo inclui métricas reais de estoque baixo, lotes próximos do vencimento, consumo HD, transferências pendentes e divergências de inventário.
# Indicadores de Compras

O dashboard executivo passa a expor compras pendentes, atrasadas, recebimentos do dia, itens críticos para compra, fornecedores com pendência e valor mensal comprado, respeitando as permissões de compras.
# Indicadores de Farmácia Clínica

O dashboard executivo inclui revisões pendentes, prescrições com alerta, dispensações pendentes/do dia, intervenções abertas e conciliações pendentes conforme permissões do usuário.
# Atualização Prompt 52

Dashboards de estoque, farmácia e overview incluem métricas sanitárias: lotes vencidos, vencendo, recalls abertos, bloqueios ativos, descarte do mês e pacientes impactados.
# Consumo operacional

O dashboard de consumo exibe consumos do dia, consumos HD, devoluções, perdas, custo operacional e ranking de materiais/medicamentos consumidos com métricas baseadas nas tabelas `patient_consumptions` e `patient_consumption_items`.

# Financeiro enterprise

O dashboard executivo inclui saldo operacional, contas vencidas, receitas do mês, despesas do mês, previsão financeira e lucro operacional estimado com base em transações e saldos reais.

# Faturamento SUS

O overview e o painel SUS incluem competências abertas, sessões HD faturadas e pendentes, APACs vencendo, glosas abertas, receita estimada e produção mensal.

# Convênios e TISS

O dashboard executivo inclui lotes de convênio abertos e o painel dedicado expõe guias, erros, valores, glosas e recursos pendentes.
# Indicadores financeiros estratégicos

O dashboard executivo inclui margem operacional, custo médio por sessão HD, glosas, recuperação e fluxo projetado conforme permissão.
