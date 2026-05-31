# Observabilidade

## Endpoints

- `/health`: probe público mínimo
- `/system/health`: diagnóstico autenticado com RBAC
- `/system/metrics`: métricas técnicas autenticadas com RBAC

## Métricas

Banco, cache, storage privado, fila preparada, usuários, sessões, jobs pendentes, jobs falhos, memória PHP e espaço livre.

## Comando

```bash
php artisan nephrocore:system-check
php artisan nephrocore:system-check --json
```

O acesso aos endpoints técnicos é auditado e limitado por taxa.
