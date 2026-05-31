# Testes

## Execução

```bash
php artisan test
php artisan test tests/Feature/System/EnterpriseFinalValidationTest.php
npm run build
composer audit
```

A suíte contém testes unitários, feature e integração para autenticação, RBAC, multiunidade, prontuário, HD, estoque, farmácia, compras, consumo, financeiro, SUS, TISS, auditoria e dashboards.

Use `DatabaseTransactions` para cenários isolados e seeders coerentes para validação operacional.
