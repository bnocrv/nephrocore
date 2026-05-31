# Arquitetura final enterprise

O NephroCore usa módulos Laravel por domínio em `app/Modules`, controllers finos, services para regras, policies e Form Requests para autorização e validação, models Eloquent com escopo multiunidade e auditoria central via `AuditLogger`.

## Fluxo

Rotas autenticadas passam por atividade do usuário, acesso ao painel, troca de senha e contexto de unidade. Operações sensíveis usam RBAC, policies, storage privado e eventos de auditoria.

## Domínios

Clínica, HD, SAE, agenda, operações, estoque, compras, farmácia, consumo, financeiro, SUS, convênios/TISS, compliance e Core compartilham usuários, unidades, notificações e trilha auditável.

## Padrões

- Persistência histórica para snapshots e relatórios
- Downloads por controller autorizado
- Componentes Blade reutilizáveis
- Paginação e eager loading nas listagens operacionais
- Health probe público mínimo e observabilidade detalhada protegida
