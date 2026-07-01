# NephroCore Production Readiness

Este checklist orienta a preparação do NephroCore para uma operação real em clínica de diálise.

## Infraestrutura

- `APP_ENV=production`
- `APP_DEBUG=false`
- `APP_URL=https://...`
- `SESSION_SECURE_COOKIE=true`
- Banco MySQL com backup automático e restauração testada.
- Fila persistente com worker supervisionado.
- Storage privado fora de `public/` para documentos clínicos, exames e assinaturas.
- Logs centralizados e retenção definida.

## Integrações

- `TDMS_INGEST_TOKEN` configurado e rotacionado periodicamente.
- Integração de máquinas usando `POST /integrations/tdms/measurements`.
- Importação de laboratório via `php artisan clinical:import-lab-results`.
- Exportações SUS/TISS tratadas como preparadas até homologação com layout oficial e operadoras.

## Assinatura Digital

- Para assinatura qualificada, usar certificado ICP-Brasil válido.
- Configurar `ICP_BRASIL_SIGNATURE_ENABLED=true`, `ICP_BRASIL_CERTIFICATE_PATH` e `ICP_BRASIL_PRIVATE_KEY_PATH`.
- Validar documentos no verificador oficial configurado em `ICP_BRASIL_VERIFIER_URL`.

## Comandos De Auditoria

```bash
php artisan nephrocore:system-check
php artisan nephrocore:production-check
php artisan test
npm run build
```
