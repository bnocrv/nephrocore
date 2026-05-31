# Governanca Administrativa

O NephroCore possui uma camada administrativa voltada para seguranca operacional, protecao do usuario master e gestao controlada de acesso. Esta camada prepara o sistema para auditoria completa sem misturar regras criticas em controllers ou views.

## Usuario Master

O usuario master e criado pelo `MasterUserSeeder` usando, em ordem de prioridade:

- `NEPHROCORE_MASTER_EMAIL` e `NEPHROCORE_MASTER_NAME`
- `MASTER_USER_EMAIL`, `MASTER_USER_NAME` e `MASTER_USER_PASSWORD`

Garantias:

- sempre possui role `master`;
- recebe todas as permissoes por meio da matriz RBAC;
- permanece ativo;
- usa `America/Sao_Paulo` e `pt_BR` por padrao;
- nao tem senha sobrescrita quando ja existe;
- preserva dados pessoais ja preenchidos.

## Protecao do Master

As regras ficam em `App\Services\Security\MasterProtectionService`.

Bloqueios principais:

- usuario nao-master nao edita master;
- ultimo master ativo nao pode ser desativado;
- ultimo master ativo nao pode perder a role `master`;
- master nao pode ser excluido por fluxo operacional comum;
- operacoes criticas envolvendo master exigem permissao `master.protect`.

## Acoes Sensiveis

O middleware `sensitive.confirmed` exige confirmacao de senha recente quando `NEPHROCORE_REQUIRE_PASSWORD_CONFIRMATION=true`.

Acoes protegidas:

- desativar usuario;
- alterar dados sensiveis via atualizacao administrativa;
- resetar senha;
- forcar logout;
- encerrar sessao;
- alterar configuracoes de seguranca futuramente.

## Sessoes Administrativas

`SessionManagementService` le a tabela `sessions` e fornece:

- listagem de sessoes ativas;
- contagem por usuario;
- encerramento de sessao individual;
- logout forcado por usuario preservando a sessao do proprio administrador quando aplicavel.

Tela:

- `GET /administration/sessions`

## Painel de Seguranca

`SecurityOverviewService` agrega indicadores reais e calculados para:

- usuarios ativos;
- usuarios inativos;
- masters ativos;
- sessoes ativas;
- permissoes criticas;
- ambiente atual;
- status de RBAC, autenticacao, sessoes e banco.

Tela:

- `GET /administration/security`

## Permissoes Administrativas

Permissoes adicionadas:

- `security.view`
- `security.manage`
- `sessions.view`
- `sessions.manage`
- `users.activate`
- `users.deactivate`
- `users.force_logout`
- `users.reset_password`
- `master.protect`

O role `master` recebe todas. `administrator` recebe permissoes administrativas, exceto `master.protect`. `auditor` recebe visao de seguranca e sessoes.

## Fluxo Futuro de Auditoria

Este prompt prepara eventos como:

- `user.activated`
- `user.deactivated`
- `user.password_reset`
- `user.force_logout`

A auditoria completa deve consolidar esses eventos no Prompt 7, incluindo trilha detalhada, diffs, retencao, exportacao e filtros LGPD.

## Auditoria Enterprise

O Prompt 7 consolidou a trilha em `/compliance/audit-logs`, com registro de ações administrativas, bloqueios contra master, logout forçado, reset de senha, acessos negados e exportação CSV protegida por permissão.
# Atualização: Notificações

Ações administrativas relevantes, como criação, desativação, reativação, reset de senha e logout forçado, agora disparam notificações internas auditáveis para administradores e masters.
