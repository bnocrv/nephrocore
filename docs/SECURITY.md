# Segurança enterprise

- RBAC centralizado em `RbacMatrix` e políticas por recurso
- Auditoria para operações críticas, downloads, faturamento e observabilidade
- Storage privado para documentos clínicos e relatórios
- Contexto multiunidade para isolamento operacional
- Headers HTTP de hardening em respostas web
- Throttling em endpoints técnicos protegidos
- Cookies HTTP-only, SameSite e secure em produção

Uploads devem permanecer validados por tipo, tamanho e autorização. Downloads devem ocorrer somente por controllers protegidos. Dados sensíveis não devem ser enviados a logs.

Para LGPD, revise periodicamente permissões, retenção, trilhas auditáveis e acessos excepcionais.
