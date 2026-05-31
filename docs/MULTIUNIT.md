# Multiunidade

O contexto multiunidade usa organizações, clínicas, unidades e vínculo de usuários a unidades. O módulo de pacientes usa `unit_id` e respeita `session('current_unit_id')` para listagem e acesso.

Quando o banco ainda possui schema legado parcial de unidades, os guards ficam tolerantes para preservar acesso ao painel e permitir migrações incrementais. Com `unit_user` e colunas enterprise completas disponíveis, a policy de pacientes aplica isolamento por unidade.

## Convênios

Operadoras e planos aceitam escopo global ou por unidade. Vínculos de paciente exigem unidade e acompanham o contexto assistencial.

## Timeline Clínica

Eventos da timeline possuem `unit_id` obrigatório e são filtrados por `current_unit_id` nos services de consulta e no dashboard.

Setores, salas e posições HD possuem `unit_id` obrigatório. Códigos são únicos por unidade e consultas operacionais usam `forCurrentUnit()` para evitar vazamento entre unidades.
