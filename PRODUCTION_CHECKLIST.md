# Checklist de Produção - NephroCore

Use este checklist antes de liberar o sistema em servidor real.

## Servidor

- [ ] PHP 8.1+ instalado.
- [ ] MySQL ou MariaDB instalado.
- [ ] Extensão `pdo_mysql` ativa.
- [ ] Composer executado com `--no-dev`.
- [ ] HTTPS/SSL ativo.
- [ ] Renovação do certificado configurada.
- [ ] Espaço em disco monitorado.

## Estrutura Pública

- [ ] Domínio aponta somente para `public/`.
- [ ] `app/` não está público.
- [ ] `config/` não está público.
- [ ] `database/` não está público.
- [ ] `storage/` não está público.
- [ ] `logs/` não está público.
- [ ] `vendor/` não está público.
- [ ] Listagem de diretórios desativada.

## Banco de Dados

- [ ] Banco criado com `utf8mb4`.
- [ ] Usuário específico criado.
- [ ] Usuário `root` não é usado pela aplicação.
- [ ] Senha forte configurada.
- [ ] Scripts SQL importados.
- [ ] Admin inicial criado.
- [ ] Senha do admin inicial trocada.

## Configuração

- [ ] `config/database.php` configurado.
- [ ] `config/env.php` configurado.
- [ ] `APP_ENV=production`.
- [ ] `APP_DEBUG=false`.
- [ ] `BASE_URL` usa HTTPS.
- [ ] Nenhuma credencial real está versionada.

## Arquivos Sensíveis

- [ ] `public/test-db.php` removido ou bloqueado.
- [ ] `database/seed_admin.php` removido ou bloqueado.
- [ ] Arquivos `.sql` não são acessíveis via navegador.
- [ ] Backups não são acessíveis via navegador.
- [ ] Logs não são acessíveis via navegador.

## Permissões

- [ ] `storage/` gravável pelo servidor web.
- [ ] `logs/` gravável pelo servidor web.
- [ ] `storage/backups/` protegido.
- [ ] `storage/pdfs/` protegido.
- [ ] `storage/api_rate_limits/` gravável.
- [ ] `config/` protegido.

## Segurança

- [ ] `display_errors=Off`.
- [ ] `log_errors=On`.
- [ ] Cookies seguros configurados.
- [ ] CSRF testado em formulários.
- [ ] Rate limit testado no login/API.
- [ ] Permissões por perfil testadas.
- [ ] API REST exige Bearer Token.
- [ ] Tokens antigos revogados.
- [ ] Senhas fortes aplicadas.

## Módulos

- [ ] Login funcionando.
- [ ] Dashboard carregando.
- [ ] Usuários funcionando.
- [ ] Pacientes funcionando.
- [ ] Prontuário funcionando.
- [ ] Sessões de diálise funcionando.
- [ ] Agenda funcionando.
- [ ] Painel ao vivo funcionando.
- [ ] Estoque funcionando.
- [ ] Financeiro funcionando.
- [ ] Relatórios funcionando.
- [ ] Notificações funcionando.
- [ ] LGPD/privacidade funcionando.
- [ ] Exportação PDF funcionando.
- [ ] API REST funcionando.

## Backup

- [ ] Backup diário do banco configurado.
- [ ] Backup dos arquivos configurado.
- [ ] Backup copiado para fora do servidor principal.
- [ ] Restauração do banco testada.
- [ ] Restauração dos arquivos testada.
- [ ] Responsável pelo backup definido.

## LGPD e Operação

- [ ] Termos de consentimento revisados juridicamente.
- [ ] Política interna de acessos definida.
- [ ] Equipe orientada sobre uso mínimo necessário de dados.
- [ ] Processo de revogação/consulta de consentimento definido.
- [ ] Processo de atendimento a titulares definido.
- [ ] Procedimento de incidente de segurança definido.

## Liberação Final

- [ ] Teste completo feito em desktop.
- [ ] Teste completo feito em celular.
- [ ] Teste completo feito em tablet, se aplicável.
- [ ] Responsável técnico aprovou.
- [ ] Responsável da clínica aprovou.
- [ ] Data de entrada em produção definida.
