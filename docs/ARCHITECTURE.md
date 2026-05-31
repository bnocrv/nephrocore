# Arquitetura do NephroCore

## Objetivo

O NephroCore é uma plataforma enterprise para gestão clínica, operacional e administrativa de serviços de nefrologia e hemodiálise. A arquitetura deve sustentar rastreabilidade, segurança, crescimento por módulos, governança de dados e evolução incremental sem transformar o código em uma base monolítica difícil de manter.

## Divisão Modular

O sistema é organizado por domínios de negócio dentro de `app/Modules`. Cada módulo concentra seu próprio vocabulário, casos de uso, controllers, requests, services, models e políticas quando a funcionalidade for implementada.

- `Core`: recursos transversais da aplicação, health checks, infraestrutura interna, suporte técnico e serviços compartilhados de baixo nível.
- `Administration`: usuários administrativos, unidades, cadastros institucionais, parâmetros de operação e governança organizacional.
- `Clinical`: pacientes, prontuário, exames, prescrições, evoluções, alertas clínicos e documentos assistenciais.
- `Dialysis`: sessões de hemodiálise, agendas, máquinas, cadeiras, intercorrências, medicações aplicadas e prescrições dialíticas.
- `Billing`: faturamento SUS, convênios, TISS, guias, glosas, procedimentos e ciclo de receita.
- `Inventory`: estoque, farmácia, produtos, lotes, movimentações, rastreabilidade e suprimentos.
- `Compliance`: auditoria, LGPD, consentimento, retenção, evidências regulatórias e controles de privacidade.
- `Analytics`: indicadores operacionais, assistenciais, financeiros, executivos e integrações futuras de BI.

Recursos realmente reutilizáveis entre módulos ficam em `app/Shared`.

## Organização dos Diretórios

```text
app/Modules/{Module}/
├── Actions/
├── DTOs/
├── Enums/
├── Http/
│   ├── Controllers/
│   ├── Middleware/
│   └── Requests/
├── Models/
├── Policies/
├── Services/
└── Support/
```

`resources/views/pages` agrupa páginas Blade por área funcional. Componentes reutilizáveis ficam em `resources/views/components`, separados por UI, layout e feedback.

`routes/modules` concentra rotas por domínio. O arquivo `routes/web.php` deve atuar como composição da camada web, carregando autenticação, core e módulos administrativos.

## Por Que Arquitetura Modular

Nefrologia e hemodiálise combinam fluxos clínicos críticos, operação recorrente, faturamento específico, estoque sensível e exigências de compliance. A modularização reduz acoplamento, facilita testes, melhora a leitura do domínio e permite que cada área evolua em seu próprio ritmo.

Essa estrutura também prepara o projeto para permissões granulares, auditoria por domínio, integrações futuras e eventual extração de serviços sem exigir uma reescrita ampla.

## Convenções de Nomes

- Módulos usam `StudlyCase`: `Clinical`, `Dialysis`, `Billing`.
- Controllers terminam com `Controller`: `PatientController`.
- Services terminam com `Service`: `PatientService`.
- Actions usam verbo e objeto de negócio: `CreatePatientAction`.
- DTOs terminam com `Data` ou `DTO`: `PatientData`.
- Requests terminam com `Request`: `StorePatientRequest`.
- Policies terminam com `Policy`: `PatientPolicy`.
- Tabelas usam plural em `snake_case`: `patients`, `dialysis_sessions`.
- Rotas usam kebab-case: `medical-records`, `billing-guides`.

## Onde Criar Cada Artefato

- Controllers HTTP: `app/Modules/{Module}/Http/Controllers`.
- Form Requests: `app/Modules/{Module}/Http/Requests`.
- Models do domínio: `app/Modules/{Module}/Models` quando novos domínios forem migrados para a estrutura modular.
- Services: `app/Modules/{Module}/Services`.
- Actions: `app/Modules/{Module}/Actions`.
- DTOs: `app/Modules/{Module}/DTOs`.
- Enums: `app/Modules/{Module}/Enums`.
- Policies: `app/Modules/{Module}/Policies`.
- Helpers e suporte reutilizável: `app/Shared`.
- Views: `resources/views/pages/{module}` ou componentes reutilizáveis em `resources/views/components`.
- Rotas: `routes/modules/{module}.php`.

## Regras Para Próximos Desenvolvimentos

1. Não criar página vazia: toda tela precisa ter propósito real e estado visual coerente.
2. Não criar funcionalidade clínica parcial sem fluxo, validação, regra de acesso e persistência definidos.
3. Manter controllers pequenos e explícitos.
4. Colocar regra de negócio em services ou actions.
5. Usar migrations idempotentes e sem duplicar estruturas existentes.
6. Validar entrada com Form Requests.
7. Proteger rotas por middleware adequado.
8. Registrar decisões importantes na documentação.
9. Priorizar nomes claros do domínio de nefrologia e hemodiálise.
10. Preservar rastreabilidade, auditoria e segurança desde o desenho inicial.
# Atualização: Pacientes

O módulo clínico de pacientes vive em `app/Modules/Clinical` com model, services, requests e controller próprios. A tabela `patients` foi evoluída sem duplicar o cadastro legado.
