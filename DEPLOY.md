# Deploy em Produção - NephroCore

Este guia descreve como preparar o NephroCore para rodar em ambiente real com foco em segurança, isolamento de arquivos internos e previsibilidade operacional.

O ponto mais importante é simples:

```text
Somente public/ deve ser exposto pela web.
```

## 1. Requisitos

- PHP 8.1 ou superior, preferencialmente 8.2+.
- MySQL 8 ou MariaDB equivalente.
- Extensão `pdo_mysql` ativa.
- Composer disponível no ambiente de build ou no servidor.
- HTTPS obrigatório em produção.
- Rotina de backup do banco e dos arquivos.
- Permissão de escrita em `storage/` e `logs/`.

Extensões PHP recomendadas:

```text
pdo_mysql
mbstring
openssl
json
fileinfo
zip
curl
dom
```

## 2. Estrutura Recomendada

Estrutura ideal em VPS, servidor dedicado ou hospedagem com raiz configurável:

```text
/var/www/nephrocore/
|-- app/
|-- config/
|-- database/
|-- logs/
|-- resources/
|-- storage/
|-- vendor/
|-- public/          <-- DocumentRoot do Apache/Nginx
|-- composer.json
|-- composer.lock
|-- README.md
|-- DEPLOY.md
`-- PRODUCTION_CHECKLIST.md
```

A raiz do domínio deve apontar para:

```text
/var/www/nephrocore/public
```

Nunca aponte o domínio para a raiz do projeto, porque ela contém código interno, SQL, logs, backups e configurações.

## 3. Preparação do Projeto

Em um ambiente limpo:

```bash
composer install --no-dev --optimize-autoloader
```

Crie os arquivos locais de configuração:

```bash
cp config/database.example.php config/database.php
cp config/env.example.php config/env.php
```

Configure `config/database.php` com as credenciais reais do banco.

## 4. Banco de Dados

Crie o banco com `utf8mb4`:

```sql
CREATE DATABASE nephrocore CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Crie um usuário específico. Não use `root`:

```sql
CREATE USER 'nephrocore_user'@'localhost' IDENTIFIED BY 'SENHA_FORTE_AQUI';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, REFERENCES
ON nephrocore.* TO 'nephrocore_user'@'localhost';
FLUSH PRIVILEGES;
```

Importe os scripts SQL nesta ordem:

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

Importe apenas arquivos existentes na versão atual do projeto.

## 5. Configuração de Ambiente

`config/database.php`:

```php
return [
    'host' => '127.0.0.1',
    'port' => '3306',
    'database' => 'nephrocore',
    'username' => 'nephrocore_user',
    'password' => 'SENHA_FORTE_AQUI',
    'charset' => 'utf8mb4',
];
```

`config/env.php`:

```php
return [
    'APP_ENV' => 'production',
    'APP_DEBUG' => false,
    'DB_HOST' => '127.0.0.1',
    'DB_NAME' => 'nephrocore',
    'DB_USER' => 'nephrocore_user',
    'DB_PASS' => 'SENHA_FORTE_AQUI',
    'BASE_URL' => 'https://seudominio.com.br',
];
```

Esses arquivos não devem ser versionados.

## 6. InfinityFree

Em hospedagens compartilhadas como InfinityFree, normalmente a pasta pública é `htdocs`.

Opção mais segura:

1. Gere um pacote de deploy contendo a aplicação já ajustada.
2. Garanta que os arquivos internos tenham `.htaccess` com `Require all denied`.
3. Envie os arquivos para a estrutura exigida pela hospedagem.
4. Configure o banco MySQL no painel.
5. Edite `config/database.php` com host, usuário, banco e senha da InfinityFree.
6. Importe os scripts SQL pelo phpMyAdmin da hospedagem.
7. Remova ou bloqueie arquivos auxiliares de teste.

Arquivos que exigem atenção especial:

```text
public/test-db.php
database/seed_admin.php
config/database.php
config/env.php
storage/
logs/
```

Se a hospedagem expuser mais que `public/`, os `.htaccess` das pastas internas se tornam ainda mais importantes.

## 7. Segurança Obrigatória

Desative exibição de erros:

```ini
display_errors = Off
log_errors = On
```

Use HTTPS. Sem HTTPS, senhas, cookies e tokens podem trafegar de forma insegura.

Configure sessões seguras:

```ini
session.cookie_httponly = 1
session.use_only_cookies = 1
session.cookie_secure = 1
session.cookie_samesite = Lax
```

Não remova:

- tokens CSRF;
- validações backend;
- rate limit;
- prepared statements;
- controle de acesso por perfil;
- logs de auditoria.

## 8. Arquivos de Teste

Antes da liberação, remova ou bloqueie:

```text
public/test-db.php
database/seed_admin.php
```

Se precisar manter `seed_admin.php`, execute apenas em ambiente controlado e depois remova novamente.

## 9. Permissões

O servidor web precisa escrever em:

```text
storage/
logs/
storage/backups/
storage/pdfs/
storage/api_rate_limits/
```

Em Linux:

```bash
sudo chown -R www-data:www-data storage logs
sudo chmod -R 775 storage logs
```

Pastas que não devem ser públicas:

```text
app/
config/
database/
storage/
logs/
vendor/
```

## 10. Apache

Exemplo de VirtualHost:

```apache
<VirtualHost *:80>
    ServerName seudominio.com.br
    Redirect permanent / https://seudominio.com.br/
</VirtualHost>

<VirtualHost *:443>
    ServerName seudominio.com.br
    DocumentRoot /var/www/nephrocore/public

    SSLEngine on
    SSLCertificateFile /etc/letsencrypt/live/seudominio.com.br/fullchain.pem
    SSLCertificateKeyFile /etc/letsencrypt/live/seudominio.com.br/privkey.pem

    <Directory /var/www/nephrocore/public>
        AllowOverride All
        Require all granted
        Options -Indexes
    </Directory>

    <Directory /var/www/nephrocore>
        Options -Indexes
    </Directory>
</VirtualHost>
```

Módulos úteis:

```bash
sudo a2enmod rewrite ssl headers
sudo systemctl reload apache2
```

## 11. Nginx

Exemplo:

```nginx
server {
    listen 80;
    server_name seudominio.com.br;
    return 301 https://$host$request_uri;
}

server {
    listen 443 ssl http2;
    server_name seudominio.com.br;

    root /var/www/nephrocore/public;
    index index.php;

    ssl_certificate /etc/letsencrypt/live/seudominio.com.br/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/seudominio.com.br/privkey.pem;

    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header Referrer-Policy "strict-origin-when-cross-origin" always;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.2-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known) {
        deny all;
    }

    location ~* \.(sql|env|log|ini|bak)$ {
        deny all;
    }
}
```

## 12. Backup

Backup diário do banco:

```bash
mysqldump -u nephrocore_user -p --single-transaction --routines --triggers nephrocore > /backups/nephrocore_db_$(date +%F).sql
```

Backup de arquivos deve incluir:

```text
app/
config/
public/
resources/
storage/uploads, se existir
composer.json
composer.lock
```

Mantenha cópia externa e teste restauração periodicamente.

## 13. Pós-Deploy

Valide:

- login admin;
- troca de senha;
- permissões por perfil;
- cadastro de paciente;
- sessão de diálise;
- prontuário;
- agenda;
- estoque;
- financeiro;
- relatórios;
- geração de PDF;
- API com Bearer Token;
- logs;
- backup;
- restauração em ambiente separado.

## 14. LGPD

O sistema possui recursos técnicos de apoio à privacidade, mas conformidade jurídica depende de processos da clínica.

Revise:

- política de privacidade;
- termos de consentimento;
- base legal;
- retenção;
- descarte;
- controle de acesso;
- resposta a titulares;
- proteção de backups.
