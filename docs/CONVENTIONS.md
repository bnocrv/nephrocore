# Convenções do NephroCore

## Models

Models usam singular em `StudlyCase` e representam conceitos reais do domínio, como `Patient`, `DialysisSession` e `BillingGuide`. Relações devem ter nomes expressivos e tipos de retorno quando possível.

## Controllers

Controllers terminam com `Controller`, ficam no módulo responsável e devem coordenar HTTP, autorização, validação e resposta. Regra de negócio não deve ficar no controller.

## Services

Services terminam com `Service` e agrupam operações de domínio que podem ser reutilizadas por controllers, commands, jobs ou actions. Um service deve ter responsabilidade clara e não virar uma classe genérica de utilidades.

## Actions

Actions representam casos de uso específicos e nomeados com verbo e objeto, como `CreatePatientAction` ou `CloseDialysisSessionAction`. Devem ser preferidas quando um fluxo tem etapas bem definidas, validações de domínio e efeitos colaterais controlados.

## Requests

Form Requests terminam com `Request`, por exemplo `StorePatientRequest` e `UpdateBillingGuideRequest`. Devem concentrar validação, preparação de dados e autorização da entrada HTTP.

## Migrations

Migrations devem usar nomes descritivos em `snake_case`, com timestamp padrão do Laravel. Não duplicar tabelas já existentes. Mudanças incrementais devem ser feitas por nova migration, nunca editando migrations já executadas em ambientes compartilhados.

## Tabelas

Tabelas usam plural em `snake_case`: `patients`, `clinical_evolutions`, `dialysis_sessions`. Tabelas pivô usam os nomes das entidades em ordem semântica e em singular quando seguir a convenção do Laravel.

## Campos

- `id`: chave primária padrão.
- `uuid`: usar quando houver exposição externa, integração, rastreabilidade pública ou necessidade de identificador não sequencial.
- `created_at` e `updated_at`: padrão em tabelas transacionais e cadastrais.
- `deleted_at`: usar soft deletes quando exclusão física prejudicar rastreabilidade ou segurança.
- `created_by`, `updated_by`, `deleted_by`: reservar para auditoria de autoria quando a entidade exigir trilha operacional.

## Rotas

Rotas ficam em `routes/modules/{module}.php`, usam kebab-case e nomes hierárquicos por domínio. Rotas administrativas devem permanecer sob o prefixo `admin` quando exigirem autenticação e controle de acesso.

## Views

Views de páginas ficam em `resources/views/pages/{module}`. Componentes reutilizáveis ficam em `resources/views/components/ui`, `resources/views/components/layout` ou `resources/views/components/feedback`.

## Padrão Visual Futuro

A interface deve ser limpa, profissional e densa o suficiente para operação clínica e administrativa. Evitar telas promocionais dentro do sistema autenticado. Priorizar contraste, legibilidade, estados claros, tabelas escaneáveis, filtros objetivos, feedback de ações e navegação previsível.
