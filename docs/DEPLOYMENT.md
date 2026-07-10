# Deploy Ubuntu

Guia operacional para publicar o NephroCore em produção com HTTPS, fila supervisionada, scheduler, storage privado, backup e restauração testável.

## Requisitos

- PHP 8.5+ com extensões exigidas pelo Laravel e MySQL.
- Composer.
- Node.js LTS e npm.
- MySQL 8+.
- nginx com TLS/HTTPS.
- supervisor para workers de fila.
- cron para scheduler.
- Usuário de deploy sem privilégios administrativos permanentes.

## Ambiente

Use `.env.production.example` como referência e mantenha segredos fora do repositório.

Valores obrigatórios:

```bash
APP_ENV=production
APP_DEBUG=false
APP_URL=https://seudominio.example
SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
SESSION_ENCRYPT=true
CACHE_STORE=database
QUEUE_CONNECTION=database
LOG_CHANNEL=stack
LOG_STACK=daily
LOG_LEVEL=warning
```

Também configure `APP_KEY`, credenciais MySQL, usuário master, `TDMS_INGEST_TOKEN`, SMTP real quando houver notificação externa e dados de assinatura digital quando ICP-Brasil for habilitada.

## Instalação

```bash
composer install --no-dev --optimize-autoloader
npm ci
npm run build
php artisan migrate --force
php artisan db:seed --force
php artisan storage:link
php artisan optimize
php artisan nephrocore:system-check
php artisan nephrocore:production-check
```

## Permissões

O usuário do PHP-FPM precisa escrever em:

```bash
storage/
bootstrap/cache/
```

Exemplo:

```bash
sudo chown -R www-data:www-data storage bootstrap/cache
sudo find storage bootstrap/cache -type d -exec chmod 775 {} \;
sudo find storage bootstrap/cache -type f -exec chmod 664 {} \;
```

Documentos clínicos, exames, assinaturas e exports ficam no disco privado `local`, em `storage/app/private`, e não devem ser servidos diretamente pelo nginx.

## nginx

O servidor deve apontar para `public/`, bloquear arquivos ocultos e usar HTTPS.

Exemplo mínimo:

```nginx
server {
    listen 443 ssl http2;
    server_name nephrocore.example.com;
    root /var/www/nephrocore/public;

    index index.php;

    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.5-fpm.sock;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

## Filas

Use supervisor para manter o worker ativo.

```ini
[program:nephrocore-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/nephrocore/artisan queue:work database --sleep=3 --tries=3 --timeout=120
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
numprocs=1
redirect_stderr=true
stdout_logfile=/var/www/nephrocore/storage/logs/worker.log
stopwaitsecs=130
```

Depois:

```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl status
```

## Scheduler

Configure o cron do usuário de execução:

```cron
* * * * * cd /var/www/nephrocore && php artisan schedule:run >> /dev/null 2>&1
```

## Logs

Produção deve usar logs diários com retenção:

```bash
LOG_CHANNEL=stack
LOG_STACK=daily
LOG_LEVEL=warning
LOG_DAILY_DAYS=30
```

Para operação real, encaminhe logs para solução centralizada e monitore `storage/logs`, `failed_jobs` e erros HTTP 5xx.

## Backup

O repositório inclui `scripts/backup.sh`. Ele gera:

- dump MySQL compactado;
- tar do storage privado;
- checksums SHA-256;
- manifesto textual.

Uso:

```bash
BACKUP_DIR=/var/backups/nephrocore BACKUP_RETENTION_DAYS=14 scripts/backup.sh
```

Agende em cron fora do horário crítico:

```cron
15 2 * * * cd /var/www/nephrocore && BACKUP_DIR=/var/backups/nephrocore scripts/backup.sh >> storage/logs/backup.log 2>&1
```

Copie backups para storage externo criptografado. Backup local sozinho não cobre perda do servidor.

## Restauração

Teste restore periodicamente em ambiente isolado.

```bash
scripts/restore.sh /var/backups/nephrocore/database-YYYYmmdd-HHMMSS.sql.gz /var/backups/nephrocore/private-storage-YYYYmmdd-HHMMSS.tar.gz
```

O script pede confirmação explícita, restaura banco, restaura storage privado quando informado, limpa cache otimizado e executa `nephrocore:system-check`.

## Validação Final

Antes de liberar:

```bash
composer audit --format=plain
npm run build
php artisan test --compact
php artisan route:list --except-vendor
php artisan nephrocore:system-check
php artisan nephrocore:production-check
```

Também valide login, unidade ativa, dashboard, paciente, sessão HD, documento privado, download autorizado, fila, scheduler, backup e restore.
