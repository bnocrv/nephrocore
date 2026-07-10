# Runbook de entrada em produção

Este runbook separa validação local, liberação técnica e operação real. Ele deve ser executado em ambiente de homologação antes de qualquer clínica usar dados reais.

## 1. Ambiente final

- Definir domínio HTTPS definitivo.
- Criar `.env` a partir de `.env.production.example`.
- Configurar `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://...`.
- Configurar `SESSION_SECURE_COOKIE=true` e `SESSION_ENCRYPT=true`.
- Gerar `APP_KEY` exclusivo.
- Remover qualquer credencial demo, senha padrão ou token temporário.

## 2. Instalação

```bash
composer install --no-dev --optimize-autoloader
npm ci
npm run build
php artisan migrate --force
php artisan db:seed --force
php artisan storage:link
php artisan optimize
```

## 3. Serviços operacionais

- Worker de fila ativo via supervisor.
- Scheduler no cron com `php artisan schedule:run` a cada minuto.
- SMTP real configurado quando houver envio externo.
- Logs diários com retenção definida.
- Monitoramento para HTTP 5xx, `failed_jobs`, disco, CPU e memória.

## 4. Validação técnica

```bash
composer audit --format=plain
npm run build
php artisan test
php artisan route:list --except-vendor
php artisan nephrocore:system-check
php artisan nephrocore:production-check
```

## 5. Validação funcional mínima

- Login interno.
- Login do portal do paciente.
- Troca de unidade.
- Cadastro e consulta de paciente.
- Documento privado com download autorizado.
- Sessão HD com prescrição aplicada.
- Dashboard sem métricas fixas de demonstração.
- Fila processando job real.
- Scheduler executando comandos agendados.
- Auditoria registrando acesso negado e ação sensível.

## 6. Backup e restore isolado

Nunca teste restore no banco de produção. Use banco isolado e storage temporário.

```bash
BACKUP_DIR=/tmp/nephrocore-backup-test scripts/backup.sh
createdb_or_mysql_database nephrocore_restore_test
cp .env .env.restore-test
```

No `.env.restore-test`, apontar `DB_DATABASE` para o banco isolado. Em seguida, executar em ambiente separado:

```bash
APP_ENV=local scripts/restore.sh /tmp/nephrocore-backup-test/database-YYYYmmdd-HHMMSS.sql.gz /tmp/nephrocore-backup-test/private-storage-YYYYmmdd-HHMMSS.tar.gz
php artisan nephrocore:system-check
```

Critérios de aceite:

- dump restaurado sem erro;
- storage privado restaurado;
- `nephrocore:system-check` OK;
- login de usuário administrativo validado;
- documento privado baixado por rota autorizada;
- backup copiado para storage externo criptografado.

## 7. Homologações externas

- SUS/APAC/BPA: validar layouts, competências, exportação e retorno com operação local.
- TISS: homologar XML, lotes, guias e glosas com operadoras reais.
- TDMS: validar token, payload, relógio, identificação da máquina e tolerância a duplicidade.
- Laboratório: validar formato CSV/HL7/API, unidade, paciente, exame, flags críticos e auditoria.
- ICP-Brasil: contratar provedor ou implementar driver A1/A3 com cadeia, carimbo de tempo e validação.

## 8. Critério de liberação

O sistema só deve receber dados reais quando todos os itens acima estiverem concluídos, registrados e aprovados por responsável técnico, operação clínica e responsável de TI.
