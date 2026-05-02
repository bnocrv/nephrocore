<?php
/**
 * NephroCore - View das Notificações Internas.
 *
 * A view apenas mostra os dados. Toda permissão e validação fica no controller/service.
 */

declare(strict_types=1);

function notificationBadge(string $type): string
{
    return match ($type) {
        'success' => 'text-bg-success',
        'warning' => 'text-bg-warning',
        'danger' => 'text-bg-danger',
        default => 'text-bg-info',
    };
}
?>
<div class="container-fluid px-0 notifications-module">
    <div class="d-flex flex-column flex-xl-row justify-content-between gap-3 mb-4">
        <div>
            <span class="eyebrow">Central interna</span>
            <h2 class="mb-1">Notificações</h2>
            <p class="text-secondary mb-0">Alertas automáticos e comunicados manuais para a equipe do NephroCore.</p>
        </div>
        <div class="d-flex gap-2 align-items-start flex-wrap">
            <form method="post" action="notifications.php">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken); ?>">
                <input type="hidden" name="action" value="mark_all_read">
                <button class="btn btn-outline-success" type="submit">Marcar todas como lidas</button>
            </form>
            <?php if (($_SESSION['user_role'] ?? '') === 'admin'): ?>
                <form method="post" action="notifications.php">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken); ?>">
                    <input type="hidden" name="action" value="generate_alerts">
                    <button class="btn btn-success" type="submit">Atualizar alertas</button>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <?php if (!empty($flash)): ?>
        <div class="alert alert-<?= e((string) $flash['type']); ?>" role="alert"><?= e((string) $flash['message']); ?></div>
    <?php endif; ?>

    <div class="row g-4">
        <div class="col-12 col-xl-8">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h3 class="h5 mb-0">Minhas notificações</h3>
                        <span class="badge text-bg-danger js-notifications-count"><?= e((string) $unreadCount); ?></span>
                    </div>

                    <?php if (empty($notifications)): ?>
                        <div class="text-center text-secondary py-5">Nenhuma notificação encontrada.</div>
                    <?php endif; ?>

                    <div class="notification-list">
                        <?php foreach ($notifications as $notification): ?>
                            <div class="notification-item <?= ((int) $notification['is_read'] === 0) ? 'unread' : ''; ?>">
                                <div class="d-flex flex-column flex-lg-row justify-content-between gap-3">
                                    <div>
                                        <div class="d-flex align-items-center gap-2 flex-wrap mb-2">
                                            <span class="badge <?= notificationBadge((string) $notification['type']); ?>"><?= e((string) $notification['type']); ?></span>
                                            <?php if ((int) $notification['is_read'] === 0): ?>
                                                <span class="badge text-bg-primary">Não lida</span>
                                            <?php endif; ?>
                                            <?php if (!empty($notification['role'])): ?>
                                                <span class="badge text-bg-light text-dark">Perfil: <?= e((string) $notification['role']); ?></span>
                                            <?php elseif (empty($notification['user_id'])): ?>
                                                <span class="badge text-bg-light text-dark">Global</span>
                                            <?php endif; ?>
                                        </div>
                                        <h4 class="h6 mb-1"><?= e((string) $notification['title']); ?></h4>
                                        <p class="mb-2 text-secondary"><?= nl2br(e((string) $notification['message'])); ?></p>
                                        <small class="text-secondary">Criada em <?= e(date('d/m/Y H:i', strtotime((string) $notification['created_at']))); ?></small>
                                        <?php if (!empty($notification['created_by_name'])): ?>
                                            <small class="text-secondary"> por <?= e((string) $notification['created_by_name']); ?></small>
                                        <?php endif; ?>
                                    </div>
                                    <div class="d-flex flex-lg-column gap-2 align-items-start align-items-lg-end">
                                        <?php if (!empty($notification['link'])): ?>
                                            <a class="btn btn-sm btn-outline-primary" href="<?= e((string) $notification['link']); ?>">Abrir</a>
                                        <?php endif; ?>
                                        <?php if ((int) $notification['is_read'] === 0): ?>
                                            <form method="post" action="notifications.php">
                                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken); ?>">
                                                <input type="hidden" name="action" value="mark_read">
                                                <input type="hidden" name="id" value="<?= e((string) $notification['id']); ?>">
                                                <button class="btn btn-sm btn-success" type="submit">Marcar como lida</button>
                                            </form>
                                        <?php else: ?>
                                            <span class="text-secondary small">Lida <?= !empty($notification['read_at']) ? e(date('d/m/Y H:i', strtotime((string) $notification['read_at']))) : ''; ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-xl-4">
            <?php if (($_SESSION['user_role'] ?? '') === 'admin'): ?>
                <div class="card border-0 shadow-sm rounded-4">
                    <div class="card-body p-4">
                        <h3 class="h5 mb-3">Criar notificação manual</h3>
                        <form method="post" action="notifications.php">
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken); ?>">
                            <input type="hidden" name="action" value="create_manual">

                            <label class="form-label">Destino</label>
                            <select class="form-select mb-3" name="target">
                                <option value="global">Global</option>
                                <option value="role">Perfil</option>
                                <option value="user">Usuário específico</option>
                            </select>

                            <label class="form-label">Perfil</label>
                            <select class="form-select mb-3" name="role">
                                <?php foreach ($roles as $role): ?>
                                    <option value="<?= e($role); ?>"><?= e($role); ?></option>
                                <?php endforeach; ?>
                            </select>

                            <label class="form-label">ID do usuário</label>
                            <input class="form-control mb-3" type="number" min="1" name="user_id" placeholder="Use apenas se o destino for usuário">

                            <label class="form-label">Tipo</label>
                            <select class="form-select mb-3" name="type">
                                <?php foreach ($types as $key => $label): ?>
                                    <option value="<?= e($key); ?>"><?= e($label); ?></option>
                                <?php endforeach; ?>
                            </select>

                            <label class="form-label">Título</label>
                            <input class="form-control mb-3" name="title" maxlength="150" required>

                            <label class="form-label">Mensagem</label>
                            <textarea class="form-control mb-3" name="message" rows="4" required></textarea>

                            <label class="form-label">Link interno opcional</label>
                            <input class="form-control mb-4" name="link" maxlength="255" placeholder="Ex.: stock.php?action=view&id=1">

                            <button class="btn btn-success w-100" type="submit">Criar notificação</button>
                        </form>
                    </div>
                </div>
            <?php else: ?>
                <div class="card border-0 shadow-sm rounded-4">
                    <div class="card-body p-4">
                        <h3 class="h5">Como funciona?</h3>
                        <p class="text-secondary mb-0">Você recebe alertas do seu perfil, notificações globais e comunicados enviados diretamente para seu usuário.</p>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
