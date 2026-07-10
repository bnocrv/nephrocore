# Autenticação do NephroCore

## Visão Geral

A autenticação do NephroCore usa a base Laravel Breeze/Blade adaptada ao design system enterprise do projeto. O scaffolding visual padrão não é usado; controllers, requests, serviços e views foram integrados ao layout premium do NephroCore.

## Fluxo de Login

1. `GET /login` exibe a tela institucional premium.
2. `POST /login` valida entrada em `LoginRequest`.
3. Rate limit bloqueia excesso de tentativas por e-mail e IP.
4. `AuthenticationService` autentica, valida usuário ativo, regenera sessão e registra último login.
5. Após login, o usuário é redirecionado para `GET /`.

## Sessões

O projeto usa `SESSION_DRIVER=database`. A tabela `sessions` guarda usuário, IP, user agent, payload e última atividade. A página `/profile` mostra as sessões ativas do usuário via `UserSessionService`.

Logout usa:

- `Auth::logout()`;
- invalidação da sessão;
- regeneração do token CSRF.

Troca de senha do usuário autenticado:

- atualiza o hash da senha;
- limpa a confirmação recente de ação sensível;
- regenera a sessão atual;
- encerra outros dispositivos via Laravel;
- registra auditoria.

Reset de senha por token:

- exige senha forte;
- usa throttle na rota;
- atualiza `remember_token`;
- encerra sessões existentes do usuário;
- registra auditoria.

## Usuários

A tabela `users` foi expandida com campos enterprise:

- `uuid`
- `first_name`
- `last_name`
- `role`
- `avatar`
- `phone`
- `document`
- `active`
- `last_login_at`
- `last_login_ip`
- `password_changed_at`
- `two_factor_enabled`
- `timezone`
- `locale`

`User` expõe accessors como `full_name`, `avatar_url` e `active_for_auth`, além de scopes para usuários ativos e perfis.

## Middlewares

- `active`: bloqueia usuários inativos e encerra a sessão.
- `panel.access`: centraliza a entrada no painel enterprise.
- `force.password.change`: exige troca quando `must_change_password` está ativo.
- `password.recent`: estrutura preparada para expiração de senha via `AUTH_PASSWORD_MAX_AGE_DAYS`.
- `role` e `permission`: mantidos para o RBAC atual e evolução futura.
- `sensitive.confirmed`: exige confirmação de senha recente em ações administrativas críticas.

## Perfis Base

`App\Shared\Enums\UserRole` define a base:

- `master`
- `administrator`
- `doctor`
- `nurse`
- `operator`

Perfis legados como `admin`, `technician`, `finance`, `stock` e `receptionist` foram preservados para compatibilidade com telas existentes. O RBAC completo será evoluído no Prompt 4.

## Seeder Master

`MasterUserSeeder` cria ou atualiza o usuário master sem duplicar registros. As credenciais vêm do `.env`:

```env
MASTER_USER_NAME="NephroCore Master"
MASTER_USER_EMAIL=master@nephrocore.local
MASTER_USER_PASSWORD=
```

Em produção, `MASTER_USER_PASSWORD` é obrigatório antes de executar o seeder. Se a senha não for definida fora de produção, o seeder gera uma senha aleatória e marca o usuário para troca de senha.

## Perfil e Avatar

`GET /profile` permite:

- atualizar nome;
- telefone;
- timezone;
- locale;
- avatar;
- senha.

Avatares são armazenados no disco público em `storage/app/public/avatars`. O upload aceita `jpg`, `jpeg`, `png` e `webp` até 2MB.

## Segurança

- CSRF em todos os formulários.
- Rate limit de login.
- Rate limit em solicitação de reset, conclusão de reset e confirmação de senha.
- Validação por Form Requests.
- Senhas fortes em reset, troca obrigatória e perfil.
- Sessão regenerada no login.
- Sessão regenerada após troca de senha.
- Sessões antigas removidas após reset por token.
- Logout com invalidação completa.
- Confirmação de senha recente em ações administrativas sensíveis.
- Proteção do último master ativo contra desativação, perda de role e exclusão operacional.
- Estrutura preparada para 2FA, auditoria e LGPD.

## Evolução Futura

O Prompt 7 deve consolidar auditoria completa para alterações RBAC adicionais, políticas LGPD avançadas e 2FA.
# Atualização: Notificações

Logins de usuários master geram alerta de segurança para perfis master. Reset administrativo de senha não expõe a senha temporária em email ou notificação.
