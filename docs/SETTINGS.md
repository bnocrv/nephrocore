# Configurações Globais

As configurações globais alimentam branding, segurança, integrações e comunicação.

O sistema de notificações lê as chaves `mail_mailer`, `mail_host`, `mail_port`, `mail_username`, `mail_password`, `mail_from_address` e `mail_from_name` via `SystemSettingService`. Alterações em grupos sensíveis como `mail`, `security` e `integrations` geram auditoria e notificação administrativa sem expor segredos.
