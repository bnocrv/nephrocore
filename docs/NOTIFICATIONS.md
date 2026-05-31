# Sistema Global de Notificações

O NephroCore usa as notificações nativas do Laravel com canais `database` e `mail`, fila compatível com `QUEUE_CONNECTION=database` e uma camada enterprise em `NotificationService`.

## Arquitetura

- `notifications`: tabela nativa do Laravel para central interna.
- `notification_preferences`: preferências por usuário, categoria e canal.
- `NotificationService`: entrada única para envio, leitura, contagem, filtros, preferências e alertas operacionais.

## Máquinas HD

O módulo de máquinas HD usa notificações controladas para máquina bloqueada, movimentação, falha/evento técnico crítico e alertas derivados de manutenção ou calibração vencida. As mensagens apontam para a ficha técnica ou evento correspondente e respeitam permissões RBAC.
- `app/Notifications/*`: classes Laravel enfileiráveis com payload padronizado.
- `resources/views/pages/notifications/*`: central e detalhe.
- `resources/views/components/feedback/*`: toasts globais por sessão.

## Categorias

`system`, `security`, `administration`, `compliance`, `clinical`, `dialysis`, `billing`, `inventory`.

## Severidades

`info`, `success`, `warning`, `critical`.

## Canais

- Painel: persistido em `notifications`.
- Email: usa `mail_*` das configurações globais; se SMTP estiver pendente, usa mailer `log`.
- Toast: exibe mensagens de sessão `success`, `error`, `warning`, `info`.

## Preferências

Usuários acessam `/profile/notifications`. Segurança crítica não pode ser totalmente desativada: o canal painel permanece ativo para alertas sensíveis.

## Como Disparar

```php
app(\App\Modules\Core\Services\NotificationService::class)->notifyAdmins([
    'title' => 'Configuração sensível alterada',
    'message' => 'Uma configuração de segurança foi atualizada.',
    'category' => 'security',
    'severity' => 'warning',
    'action_url' => route('administration.security.index'),
]);
```

Também existem `notifyUser`, `notifyRole`, `notifyPermission`, `notifyUnit`, `notifyAdmins` e `notifyMasters`.

## Integrações Atuais

- Usuário criado, desativado, reativado.
- Reset administrativo de senha.
- Logout forçado.
- Bloqueio de ação contra master.
- Login de usuário master.
- Troca de unidade ativa.
- Alteração de configuração sensível.

## Alertas Operacionais

O dashboard exibe status de ambiente, SMTP, fila e unidade ativa. Esses alertas não criam dados falsos: são derivados da configuração e sessão atuais.

## Base Clínica Futura

`ClinicalPreparedAlertNotification` existe para categorias futuras como paciente crítico, exame alterado, intercorrência HD, prescrição pendente e estoque clínico crítico. Nenhum dado clínico fictício é gravado.
