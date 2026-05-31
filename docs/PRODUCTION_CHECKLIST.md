# Checklist de produção

- [ ] `APP_ENV=production` e `APP_DEBUG=false`
- [ ] HTTPS e `SESSION_SECURE_COOKIE=true`
- [ ] Segredos fora do repositório
- [ ] Backup e restauração MySQL testados
- [ ] Permissões de `storage/` e `bootstrap/cache/`
- [ ] Worker supervisor e scheduler cron ativos
- [ ] `php artisan migrate --force`
- [ ] `php artisan optimize`
- [ ] `php artisan nephrocore:system-check`
- [ ] `/health` monitorado externamente
- [ ] Logs diários e retenção definidos
- [ ] Auditoria, RBAC e multiunidade revisados
- [ ] `php artisan test`, `npm run build` e `composer audit`
