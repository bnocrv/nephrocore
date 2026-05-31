# Máquinas de Hemodiálise

O módulo de máquinas HD adiciona controle técnico-operacional sobre a estrutura física criada em `DIALYSIS_FACILITY.md`. Ele não executa sessão de hemodiálise, leitura automática, monitoramento em tempo real ou integração TDMS real.

## Cadastro Técnico

As máquinas ficam em `dialysis_machines` e armazenam código por unidade, fabricante, modelo, número de série global, patrimônio, ano de fabricação, aquisição, instalação, versões de software/firmware, notas técnicas e notas operacionais.

Cada máquina pode ser vinculada a setor, sala e posição. Quando uma posição é informada, sala e setor são derivados da própria posição. A regra operacional impede mais de uma máquina ativa principal na mesma posição.

## Status e Disponibilidade

Status suportados: disponível, em uso preparado, manutenção, calibração, desinfecção, bloqueada, inativa e aposentada.

Máquina bloqueada, em manutenção, calibração, desinfecção, inativa ou aposentada não fica disponível. Aposentadoria desativa a máquina e mantém o histórico.

## Manutenção e Calibração

O módulo registra última e próxima manutenção preventiva, última corretiva, última e próxima calibração e última desinfecção. Vencimentos aparecem na listagem, painel de manutenção, dashboard e mapa operacional.

Eventos técnicos de manutenção preventiva e calibração atualizam automaticamente as datas da máquina quando possuem `next_due_at`.

## Eventos Técnicos

`dialysis_machine_events` registra preventiva, corretiva, calibração, desinfecção, instalação, inspeção, falha, bloqueio, desbloqueio, movimentação, atualização de software e observação.

Eventos possuem severidade, status, executor, fornecedor, ordem de serviço, custo, vencimento futuro e notas de resolução. Eventos críticos disparam notificação controlada.

## Mapa Operacional

O mapa `/dialysis/facility/map` mostra a máquina vinculada a cada cadeira/posição, status atual, bloqueio, alerta de vencimento e preparo TDMS. O mapa anterior foi preservado e apenas enriquecido.

## TDMS Preparado

Campos de integração futura existem para identificador, endereço de rede e protocolo. O valor `tdms_prepared` indica prontidão cadastral, não integração real.

## Auditoria

Eventos auditados: criação, alteração, visualização da ficha, mudança de status, bloqueio/desbloqueio, movimentação, aposentadoria, criação de evento técnico e resolução.

## Preparação para Sessões HD

A disponibilidade da máquina já está pronta para ser consultada por um futuro módulo de sessões HD, mas nenhuma sessão é criada neste prompt.
# Atualização Prompt 33

O Dashboard Sala HD reflete máquina vinculada à estação, status operacional, bloqueio, manutenção, calibração, uso e preparação TDMS. Alarmes técnicos aparecem por alertas de monitoramento e eventos de máquina já existentes.
## Indicadores E Equipamentos

Máquinas continuam sem TDMS real obrigatório. Quando dados confiáveis de equipamento forem aplicados ao monitoramento, eles poderão alimentar `DialysisIndicatorService` com `data_source = equipment_integration`, principalmente UF acumulada, fluxos médios e pesos quando disponíveis.
