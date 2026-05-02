# NephroCore

Sistema web para gestão de clínicas de nefrologia e hemodiálise, desenvolvido em PHP puro, MySQL, PDO, HTML, CSS e JavaScript.

O NephroCore é uma aplicação monolítica modular, com separação clara entre camada pública, controladores, serviços, views, middleware, segurança, persistência e scripts de banco. A proposta é ser simples de instalar em hospedagens compartilhadas, como InfinityFree, sem abrir mão de práticas essenciais de arquitetura, segurança, rastreabilidade e organização de código.

> Desenvolvido em 2026 por Bruno Carvalho.

## Índice

- [Visão Geral](#visão-geral)
- [Preview](#preview)
- [Stack Técnica](#stack-técnica)
- [Funcionalidades](#funcionalidades)
- [Arquitetura](#arquitetura)
- [Estrutura de Pastas](#estrutura-de-pastas)
- [Requisitos](#requisitos)
- [Instalação Local](#instalação-local)
- [Banco de Dados](#banco-de-dados)
- [Configuração](#configuração)
- [Acesso Inicial](#acesso-inicial)
- [Perfis e Permissões](#perfis-e-permissões)
- [Módulos](#módulos)
- [API REST](#api-rest)
- [PDF e Relatórios](#pdf-e-relatórios)
- [Segurança](#segurança)
- [LGPD e Privacidade](#lgpd-e-privacidade)
- [Deploy no InfinityFree](#deploy-no-infinityfree)
- [GitHub e Versionamento](#github-e-versionamento)
- [Manutenção](#manutenção)
- [Roadmap Técnico](#roadmap-técnico)

## Visão Geral

O NephroCore centraliza fluxos clínicos, administrativos e operacionais de uma clínica renal:

- cadastro e acompanhamento de pacientes;
- sessões de hemodiálise;
- prontuário eletrônico;
- agenda de atendimentos;
- painel ao vivo;
- estoque;
- financeiro;
- relatórios;
- notificações internas;
- privacidade, auditoria e rastreabilidade.

O projeto não usa Laravel. Ele segue uma estrutura didática e direta, ideal para estudo, manutenção manual e hospedagem compartilhada. A pasta `public/` concentra os pontos de entrada HTTP; `app/` contém as regras internas; `database/` mantém os scripts SQL; `storage/` e `logs/` guardam dados gerados em tempo de execução.

## Preview

![Tela de prontuário eletrônico do NephroCore](docs/assets/nephrocore-prontuario.png)

## Stack Técnica

- **PHP 8.1+** como linguagem principal.
- **MySQL/MariaDB** como banco relacional.
- **PDO** com prepared statements para acesso seguro aos dados.
- **Composer** para gerenciamento de dependências.
- **Dompdf** para renderização server-side de PDFs.
- **Bootstrap 5** para interface responsiva.
- **JavaScript puro** para interações e atualizações via `fetch`.
- **Apache `.htaccess`** para hardening básico em hospedagens compatíveis.

Dependência Composer atual:

```json
{
  "require": {
    "dompdf/dompdf": "^3.1"
  }
}
```

## Funcionalidades

- Autenticação com sessão segura.
- Controle de acesso baseado em perfis.
- CRUD de usuários, pacientes, estoque, agenda e financeiro.
- Registro de sessões de diálise com validação clínica.
- Prontuário eletrônico com preservação de histórico.
- Painel ao vivo com atualização assíncrona.
- Notificações automáticas e manuais.
- Relatórios em tela, CSV e PDF.
- API REST com autenticação por Bearer Token.
- Logs de auditoria para ações sensíveis.
- Recursos iniciais de LGPD, consentimento e rastreabilidade.
- Rotina administrativa de backup.

## Arquitetura

O desenho do sistema segue um modelo MVC simplificado:

- **Front Controller leve:** arquivos em `public/` recebem a requisição e delegam para controladores.
- **Controllers:** orquestram validação de entrada, permissões, chamadas ao banco e renderização.
- **Services:** concentram regras reutilizáveis, como autenticação via API, notificações e privacidade.
- **Views:** renderizam HTML com dados já preparados.
- **Middleware:** aplica autenticação e autorização antes do acesso às rotas protegidas.
- **Security:** concentra CSRF, rate limiting e sessão segura.
- **Core:** reúne conexão PDO, helpers, sessão e logger.

Essa arquitetura favorece rastreabilidade: quando uma tela apresenta comportamento inesperado, normalmente o fluxo passa por `public/*.php`, depois `app/Controllers/*Controller.php`, depois uma view em `app/Views/`.

## Estrutura de Pastas

```text
nephrocore/
|-- app/
|   |-- Controllers/       # Orquestração de casos de uso e fluxo HTTP
|   |-- Core/              # Banco, logger, sessão e helpers globais
|   |-- Helpers/           # Funções auxiliares de segurança e UI
|   |-- Middleware/        # Autenticação e autorização por perfil
|   |-- Security/          # CSRF, rate limiter e sessão segura
|   |-- Services/          # Serviços reutilizáveis de domínio
|   `-- Views/             # Templates PHP/HTML
|-- config/
|   |-- database.example.php
|   |-- env.example.php
|   |-- permissions.php
|   |-- database.php       # Local, ignorado pelo Git
|   `-- env.php            # Local, ignorado pelo Git
|-- database/
|   |-- *.sql              # Schema incremental por módulo
|   `-- seed_admin.php     # Seed inicial, usar com cuidado
|-- logs/                  # Logs locais, ignorados pelo Git
|-- public/
|   |-- api/               # Endpoints JSON
|   |-- assets/            # CSS e JavaScript
|   `-- *.php              # Entradas HTTP navegáveis
|-- resources/             # Recursos auxiliares
|-- storage/
|   |-- api_rate_limits/   # Estado do rate limiter
|   |-- backups/           # Backups gerados pelo painel
|   `-- pdfs/              # PDFs gerados
|-- composer.json
|-- composer.lock
|-- DEPLOY.md
|-- PRODUCTION_CHECKLIST.md
|-- SECURITY.md
`-- README.md
```

## Requisitos

Para desenvolvimento local:

- PHP 8.1 ou superior;
- MySQL ou MariaDB;
- extensão `pdo_mysql`;
- Composer;
- Apache, Nginx, Laragon, XAMPP ou equivalente;
- navegador moderno.

No Laragon, um caminho típico é:

```text
C:\laragon\www\nephrocore
```

URL local típica:

```text
http://localhost/nephrocore/public/
```

## Instalação Local

1. Clone ou copie o projeto:

```powershell
cd C:\laragon\www
git clone https://github.com/seu-usuario/nephrocore.git
cd nephrocore
```

2. Instale as dependências:

```powershell
composer install
```

3. Crie os arquivos locais de configuração:

```powershell
Copy-Item config\database.example.php config\database.php
Copy-Item config\env.example.php config\env.php
```

4. Ajuste `config/database.php` com os dados do seu MySQL.

5. Crie o banco:

```sql
CREATE DATABASE nephrocore CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

6. Importe os scripts SQL na ordem indicada abaixo.

7. Acesse:

```text
http://localhost/nephrocore/public/login.php
```

## Banco de Dados

Importe os arquivos SQL em ordem segura:

```text
database/schema.sql
database/security.sql
database/patients.sql
database/medical_records.sql
database/dialysis_sessions.sql
database/stock.sql
database/finance.sql
database/schedule.sql
database/notifications.sql
database/lgpd_privacy.sql
database/api_tokens.sql
```

Pelo phpMyAdmin:

1. Crie ou selecione o banco `nephrocore`.
2. Abra a aba `Importar`.
3. Escolha o primeiro arquivo SQL.
4. Execute a importação.
5. Repita para os demais arquivos.

## Configuração

O sistema lê a conexão principal em:

```text
config/database.php
```

Esse arquivo é local e fica ignorado pelo Git. Para criar um novo ambiente, use:

```text
config/database.example.php
config/env.example.php
```

Exemplo local:

```php
return [
    'host' => 'localhost',
    'port' => '3306',
    'database' => 'nephrocore',
    'username' => 'root',
    'password' => '',
    'charset' => 'utf8mb4',
];
```

Em produção, nunca use senha vazia, usuário `root` ou credenciais versionadas.

## Acesso Inicial

Depois de importar o banco, crie o administrador inicial:

```text
http://localhost/nephrocore/database/seed_admin.php
```

Credenciais locais padrão:

```text
Email: admin@nephrocore.local
Senha: Admin@123
```

Depois do primeiro login, troque a senha imediatamente.

Dashboard:

```text
http://localhost/nephrocore/public/dashboard.php
```

Teste de conexão local:

```text
http://localhost/nephrocore/public/test-db.php
```

Em produção, bloqueie ou remova `public/test-db.php` e `database/seed_admin.php`.

## Perfis e Permissões

Perfis disponíveis:

```text
admin
medico
enfermeiro
recepcao
financeiro
estoque
```

As permissões de menu e navegação ficam em:

```text
config/permissions.php
```

As páginas protegidas também validam acesso no backend com `RoleMiddleware`, impedindo bypass por URL digitada manualmente.

Exemplo:

```php
RoleMiddleware::check(['admin', 'medico']);
```

## Módulos

**Dashboard:** visão operacional conforme perfil logado.

**Usuários:** cadastro, edição, troca de senha, ativação, inativação e auditoria.

**Pacientes:** cadastro completo, busca por nome/CPF/CNS, status e histórico.

**Prontuário:** registros clínicos preservados para rastreabilidade.

**Sessões de Diálise:** controle de início, fim, cancelamento, parâmetros clínicos e validações obrigatórias.

**Agenda:** organização por pacientes, horários, cadeiras, turnos e conflitos operacionais.

**Painel ao Vivo:** visão em tempo quase real das sessões do dia.

**Estoque:** entradas, saídas, ajustes, vencimentos e estoque mínimo.

**Financeiro:** convênios, contas a pagar, contas a receber, pagamentos e cancelamentos.

**Relatórios:** extrações operacionais, exportações CSV e geração de PDF.

**Notificações:** avisos globais, por perfil, por usuário e alertas automáticos.

**LGPD:** consentimentos, logs de acesso e exportações de apoio à privacidade.

## API REST

Base local:

```text
http://localhost/nephrocore/public/api/
```

Endpoints principais:

```text
POST /login.php
GET  /me.php
GET  /patients.php
GET  /dialysis-sessions.php
GET  /medical-records.php
GET  /notifications.php
POST /notifications.php
```

Autenticação:

```text
Authorization: Bearer SEU_TOKEN
```

Gerenciamento de tokens:

```text
http://localhost/nephrocore/public/api-tokens.php
```

Exemplo no PowerShell:

```powershell
curl.exe -X POST http://localhost/nephrocore/public/api/login.php `
  -H "Content-Type: application/json" `
  -d "{\"email\":\"admin@nephrocore.local\",\"password\":\"Admin@123\",\"name\":\"App teste\"}"
```

## PDF e Relatórios

O sistema usa Dompdf para renderização de PDFs no servidor.

Endpoint:

```text
public/pdf.php
```

Exemplos:

```text
public/pdf.php?type=patient&id=1
public/pdf.php?type=medical_record&patient_id=1
public/pdf.php?type=session&id=1
public/pdf.php?type=finance
public/pdf.php?type=stock
```

Os PDFs são gerados em:

```text
storage/pdfs/
```

## Segurança

Medidas implementadas:

- sessão segura com cookies `HttpOnly`;
- tokens CSRF em formulários;
- rate limit para reduzir abuso em login/API;
- senhas com `password_hash`;
- consultas PDO parametrizadas;
- escape de saída com `htmlspecialchars`;
- autorização por perfil no backend;
- logs de auditoria e logs técnicos;
- mascaramento visual de dados sensíveis;
- bloqueio de pastas internas via `.htaccess`.

Boas práticas obrigatórias para produção:

- usar HTTPS;
- trocar credenciais padrão;
- não versionar senhas;
- proteger `app/`, `config/`, `database/`, `storage/`, `logs/` e `vendor/`;
- limitar acesso por necessidade real de trabalho;
- manter backups criptografados ou protegidos;
- testar restauração periodicamente;
- revisar permissões e usuários ativos.

## LGPD e Privacidade

O NephroCore possui recursos técnicos de apoio à privacidade, mas isso não substitui validação jurídica.

Antes de uso real com dados pessoais sensíveis de saúde, revise:

- política de privacidade;
- termos de consentimento;
- base legal de tratamento;
- retenção e descarte de dados;
- controle interno de acessos;
- rastreabilidade de consultas;
- resposta a titulares;
- política de backup e recuperação.

## Deploy no InfinityFree

O projeto foi preparado para hospedagem compartilhada, mas a regra de ouro continua sendo:

```text
Somente a pasta public/ deve ficar acessível pela internet.
```

Em hospedagens que obrigam uso de `htdocs`, envie o pacote preparado para conter `public` como raiz pública ou ajuste cuidadosamente os caminhos. Leia o guia completo:

```text
DEPLOY.md
PRODUCTION_CHECKLIST.md
SECURITY.md
```

Antes de subir:

- rode `composer install --no-dev --optimize-autoloader`;
- configure `config/database.php` com o banco da hospedagem;
- remova arquivos de teste;
- garanta `.htaccess` de bloqueio nas pastas internas;
- troque a senha do admin;
- teste login, permissões, pacientes, sessões, relatórios, PDF e API.

## GitHub e Versionamento

Este repositório foi normalizado para GitHub com:

- `.gitignore` para ignorar `vendor/`, `build/`, logs, backups, PDFs e configurações locais;
- `.gitattributes` para padronizar final de linha;
- `config/database.example.php` e `config/env.example.php` como modelos seguros;
- documentação de instalação, deploy e checklist.

Fluxo recomendado:

```powershell
git init
git add .
git commit -m "chore: normaliza projeto para versionamento"
git branch -M main
git remote add origin https://github.com/seu-usuario/nephrocore.git
git push -u origin main
```

Nunca envie:

- senhas reais;
- tokens;
- logs de produção;
- backups com dados de pacientes;
- PDFs gerados;
- pasta `vendor/`;
- pasta `build/`.

Se alguma credencial real já apareceu em arquivo local, troque a senha no provedor antes de publicar.

## Manutenção

Instalar dependências:

```powershell
composer install
```

Validar um arquivo PHP:

```powershell
php -l public/index.php
```

Validar todos os arquivos PHP principais:

```powershell
Get-ChildItem -Path app,public,config,database -Recurse -Filter *.php |
  ForEach-Object { php -l $_.FullName }
```

Limpar arquivos gerados localmente:

```powershell
Remove-Item storage\api_rate_limits\* -Force
Remove-Item logs\*.log -Force
```

Use comandos de limpeza com cuidado para não apagar backups importantes.

## Roadmap Técnico

Possíveis evoluções:

- roteador centralizado para reduzir arquivos de entrada repetitivos;
- camada Repository para isolar SQL;
- migrations versionadas;
- testes automatizados com PHPUnit;
- `.env` real com carregamento por biblioteca;
- políticas de senha mais fortes;
- expiração e rotação de tokens;
- logs estruturados em JSON;
- CSP e headers de segurança adicionais;
- CI no GitHub Actions para lint PHP e validação estática.

## Observação Final

O NephroCore é uma base funcional, didática e evolutiva. Ele já cobre domínios importantes de uma clínica de nefrologia, mas qualquer uso em produção com dados reais de saúde deve passar por revisão de segurança, revisão jurídica, validação operacional e testes com dados anonimizados.
