# Checklist de produção

## Ambiente

- [ ] `.env` baseado em `.env.production.example`.
- [ ] `APP_ENV=production`.
- [ ] `APP_DEBUG=false`.
- [ ] `APP_URL=https://...`.
- [ ] `APP_KEY` forte e exclusivo.
- [ ] Segredos fora do repositório.
- [ ] `NEPHROCORE_DEMO_MODE=false`.

## HTTPS e sessão

- [ ] TLS/HTTPS ativo no domínio final.
- [ ] `SESSION_DRIVER=database`.
- [ ] `SESSION_SECURE_COOKIE=true`.
- [ ] `SESSION_ENCRYPT=true`.
- [ ] `SESSION_HTTP_ONLY=true`.
- [ ] `SESSION_SAME_SITE=lax` ou política validada.

## Banco, cache e filas

- [ ] MySQL 8+ provisionado.
- [ ] `php artisan migrate --force`.
- [ ] `CACHE_STORE=database` ou Redis validado.
- [ ] `QUEUE_CONNECTION=database` ou Redis validado.
- [ ] Tabelas `jobs` e `failed_jobs` presentes.
- [ ] Worker supervisor ativo.
- [ ] `php artisan queue:failed` monitorado.

## Scheduler

- [ ] Cron configurado para `php artisan schedule:run` a cada minuto.
- [ ] Jobs agendados revisados.
- [ ] Logs do scheduler monitorados.

## Storage e permissões

- [ ] `storage/` gravável pelo PHP-FPM.
- [ ] `bootstrap/cache/` gravável pelo PHP-FPM.
- [ ] `php artisan storage:link` executado para arquivos públicos permitidos.
- [ ] Documentos clínicos e exports sensíveis mantidos em `storage/app/private`.
- [ ] nginx não expõe `storage/app/private`.

## Logs

- [ ] `LOG_STACK=daily`.
- [ ] `LOG_LEVEL=warning` ou política aprovada.
- [ ] `LOG_DAILY_DAYS` definido.
- [ ] Logs centralizados ou coletados por agente.
- [ ] Alertas para HTTP 5xx, jobs falhos e erros críticos.

## Backup e restore

- [ ] `scripts/backup.sh` executado com sucesso.
- [ ] Dump MySQL gerado.
- [ ] Storage privado gerado.
- [ ] Checksum e manifesto gerados.
- [ ] Backup copiado para storage externo.
- [ ] `scripts/restore.sh` testado em ambiente isolado.
- [ ] RTO/RPO definidos com a operação.

## Comandos finais

- [ ] `composer install --no-dev --optimize-autoloader`.
- [ ] `npm ci`.
- [ ] `npm run build`.
- [ ] `php artisan optimize`.
- [ ] `composer audit --format=plain`.
- [ ] `php artisan test --compact`.
- [ ] `php artisan route:list --except-vendor`.
- [ ] `php artisan nephrocore:system-check`.
- [ ] `php artisan nephrocore:production-check`.

## Validação funcional

- [ ] Login interno.
- [ ] Login portal do paciente.
- [ ] Troca de unidade.
- [ ] Cadastro/consulta de paciente.
- [ ] Documento privado e download autorizado.
- [ ] Sessão HD.
- [ ] Dashboard.
- [ ] Fila processando job.
- [ ] Scheduler executando.
- [ ] Auditoria registrando acesso negado e ação sensível.

## Pendências que não devem ser confundidas com deploy

- [ ] ICP-Brasil real se assinatura qualificada for exigida.
- [ ] Homologação SUS oficial.
- [ ] Homologação TISS oficial.
- [ ] TDMS real com equipamento validado.
- [ ] Conciliação bancária OFX/CNAB se requerida.
