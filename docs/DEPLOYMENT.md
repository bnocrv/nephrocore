# Deploy Ubuntu

## Requisitos

PHP 8.5+, Composer, Node.js LTS, MySQL 8+, nginx e supervisor.

## Processo

```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan db:seed --class=EnterpriseFinalSeeder --force
php artisan optimize
php artisan nephrocore:system-check
```

Configure nginx para servir `public/`, habilite HTTPS e conceda escrita ao usuário do PHP-FPM em `storage/` e `bootstrap/cache/`.

## Workers

Use supervisor para `php artisan queue:work --sleep=3 --tries=3 --timeout=120`. Configure cron para `php artisan schedule:run` a cada minuto.

Em produção use `APP_ENV=production`, `APP_DEBUG=false`, cookie seguro, log diário, segredo forte e credenciais externas fora do repositório.
