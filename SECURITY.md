# Segurança - NephroCore

Este projeto lida com dados clínicos e administrativos. Em qualquer ambiente real, trate o sistema como aplicação sensível.

## Segredos

Nunca envie ao GitHub:

- senhas de banco;
- tokens de API;
- logs;
- backups;
- PDFs gerados;
- dados reais de pacientes.

Use `config/database.example.php` e `config/env.example.php` como modelos. Os arquivos reais `config/database.php` e `config/env.php` são locais e ignorados pelo Git.

Se uma credencial real já foi salva em arquivo local ou compartilhada por engano, troque a senha no provedor imediatamente.

## Pastas Privadas

Estas pastas não devem ser servidas diretamente pela internet:

```text
app/
config/
database/
logs/
storage/
vendor/
```

O domínio deve apontar para `public/`. Em hospedagens compartilhadas, mantenha os `.htaccess` de bloqueio nas pastas internas.

## Produção

Obrigatório:

- HTTPS ativo;
- `display_errors=Off`;
- senha forte para todos os usuários;
- senha inicial do admin trocada;
- `public/test-db.php` removido ou bloqueado;
- `database/seed_admin.php` removido ou bloqueado;
- backup externo configurado;
- restauração testada.

## LGPD

Dados de saúde são dados pessoais sensíveis. A aplicação ajuda com rastreabilidade e consentimento, mas não garante conformidade jurídica sozinha. Valide política de privacidade, base legal, retenção, descarte e processo de atendimento a titulares com apoio especializado.
