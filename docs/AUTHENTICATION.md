# Autenticação Enterprise do NephroCore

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
MASTER_USER_PASSWORD=ChangeMe123!
```

O usuário recebe `role=master`, `active=true`, `is_active=true` e `must_change_password=false`.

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
- Validação por Form Requests.
- Senhas fortes em reset, troca obrigatória e perfil.
- Sessão regenerada no login.
- Logout com invalidação completa.
- Estrutura preparada para 2FA, auditoria e LGPD.

## Evolução Futura

O Prompt 7 deve consolidar auditoria completa para login, logout, alterações RBAC, sessões encerradas e ações sensíveis.
# Atualização: Notificações

Logins de usuários master geram alerta de segurança para perfis master. Reset administrativo de senha não expõe a senha temporária em email ou notificação.
