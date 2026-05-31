# Performance

## Backend

Listagens operacionais usam paginação e eager loading. Consultas estratégicas possuem índices compostos para competência, unidade, status e histórico KPI. Processamentos recorrentes ficam preparados para comandos e filas.

## Frontend

Vite produz assets versionados. O design system Blade reduz duplicação visual e mantém estados de loading, erro e vazio consistentes.

## Evolução

Para escala maior, adotar Redis para cache e filas, Horizon, APM, análise de queries lentas e réplicas de leitura para analytics.
