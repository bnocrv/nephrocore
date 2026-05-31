# Estrutura do Centro de Hemodiálise

O módulo cria a base física-operacional do centro HD: setores, salas e posições de tratamento. Ele não implementa máquinas, sessões, prescrição dialítica, TDMS ou monitoramento em tempo real.

## Setores

`dialysis_sectors` organiza áreas como tratamento, isolamento, preparo, recuperação, enfermagem, armazenamento, administrativo e outros. O código é único por unidade.

## Salas

`dialysis_rooms` representa salas vinculadas a uma unidade e opcionalmente a um setor. Cada sala possui tipo, status, capacidade e ordenação. Salas inativas/restritas derrubam disponibilidade das posições.

## Cadeiras, Poltronas e Leitos

`dialysis_stations` representa posições operacionais. Cada posição possui número único por sala e código único por unidade. Status de manutenção, bloqueio ou inativo impede disponibilidade.

## Capacidade

`DialysisCapacityService` calcula setores ativos, salas operacionais, posições totais, disponíveis, em manutenção, bloqueadas, capacidade de isolamento, emergência e taxa operacional.

## Mapa Visual

`DialysisFacilityMapService` prepara um grid por sala, organizado por coordenadas, fileira/coluna e número da posição. Isolamento, bloqueio, manutenção e disponibilidade aparecem destacados visualmente.

## Multiunidade

Todas as tabelas possuem `unit_id` e usam `forCurrentUnit()`. Códigos únicos são escopados por unidade.

## Auditoria

Eventos auditados: criação/alteração de setor, criação/alteração de sala, criação/alteração de posição, mudança de status, bloqueio/desbloqueio, manutenção e acesso ao mapa operacional.

## Notificações

O sistema notifica manutenção de posição, sala restrita/inativa, capacidade crítica e isolamento indisponível, sem criar ruído excessivo.

## Preparação Futura

A estrutura está pronta para vincular máquinas de hemodiálise, turnos, sessões HD, prescrição dialítica e monitoramento operacional.

## Máquinas Vinculadas

O prompt 28 adicionou `dialysis_machines` e `dialysis_machine_events`. O mapa operacional agora exibe a máquina vinculada a cada posição, status da máquina, bloqueio, alertas de manutenção/calibração e preparo TDMS sem alterar as regras de setores, salas e posições.
