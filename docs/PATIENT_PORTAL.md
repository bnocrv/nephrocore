# Portal Inteligente do Paciente

O Portal do Paciente é uma área separada do painel administrativo. Ele usa guard próprio `patient`, provider `patients_portal` e a tabela `patient_portal_accounts`. Pacientes não usam roles internas e não acessam o painel administrativo.

## Conta e convite

O acesso nasce no painel interno, dentro da tela do paciente. Usuários autorizados podem criar a conta, gerar convite, desativar, reativar ou resetar acesso. O convite usa token aleatório hasheado, expira em 7 dias e ativa a conta somente após definição de senha e aceite de termos/política.

Em ambiente local, quando email real não está configurado, o link de convite é exibido no flash da ação interna para teste.

## Dados visíveis

O portal mostra apenas:

- dados cadastrais básicos;
- convênios ativos;
- contatos ativos cadastrados;
- documentos com `patient_visible = true` e janela de visibilidade válida;
- timeline com `patient_visible = true` ou `is_patient_visible = true`, não confidencial e dentro da janela de visibilidade;
- resumo clínico permitido e agregado.

Documentos e eventos internos seguem ocultos por padrão.

## Segurança e LGPD

- Guard `patient` separado do guard `web`.
- Rotas `/portal` usam `auth:patient` e `guest:patient`.
- Login com throttle.
- Senhas são hasheadas.
- CSRF permanece ativo.
- Documento e timeline validam paciente, unidade e visibilidade explícita.
- Eventos da timeline podem usar `patient_friendly_summary` para linguagem menos técnica no portal.
- Eventos de portal não são associados a `users.id`; a identidade do paciente fica em metadata auditável.

## Auditoria

Eventos auditados:

- conta criada;
- convite enviado;
- convite aceito;
- login/logout do paciente;
- documento visualizado/baixado;
- timeline visualizada;
- perfil básico atualizado;
- conta desativada/reativada;
- reset de acesso;
- alteração de visibilidade.

Metadata padrão: `patient_id`, `portal_account_id`, `unit_id`, IP e user agent via request.

## Limitações atuais

Não há telemedicina, chat médico, pagamento online, assinatura digital, prontuário completo exposto, exames laboratoriais reais ou agenda médica completa. A agenda e exames estão preparados como blocos futuros.
