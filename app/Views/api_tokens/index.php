<?php
/** NephroCore - View admin de tokens da API. */
declare(strict_types=1);
function tokenBadge(string $status): string { return $status === 'ativo' ? 'text-bg-success' : 'text-bg-secondary'; }
?>
<div class="container-fluid px-0 api-tokens-module">
    <div class="d-flex flex-column flex-xl-row justify-content-between gap-3 mb-4">
        <div>
            <span class="eyebrow">Integração externa</span>
            <h2 class="mb-1">Tokens da API REST</h2>
            <p class="text-secondary mb-0">Gere e revogue tokens para aplicativo mobile ou integrações externas.</p>
        </div>
    </div>

    <?php if (!empty($flash)): ?><div class="alert alert-<?= e((string) $flash['type']); ?>"><?= e((string) $flash['message']); ?></div><?php endif; ?>
    <?php if (!empty($plainToken)): ?>
        <div class="alert alert-warning">
            <strong>Copie agora:</strong> este token não será exibido novamente.
            <pre class="mt-2 mb-0 p-3 bg-light rounded user-select-all"><?= e((string) $plainToken); ?></pre>
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <div class="col-12 col-xl-8">
            <div class="card border-0 shadow-sm rounded-4 mb-4"><div class="card-body p-4">
                <form class="row g-3 align-items-end" method="get">
                    <div class="col-12 col-md-5"><label class="form-label">Usuário</label><select class="form-select" name="user_id"><option value="">Todos</option><?php foreach ($users as $user): ?><option value="<?= e((string) $user['id']); ?>" <?= (int) $filters['user_id'] === (int) $user['id'] ? 'selected' : ''; ?>><?= e((string) $user['name']); ?> (<?= e((string) $user['role']); ?>)</option><?php endforeach; ?></select></div>
                    <div class="col-12 col-md-4"><label class="form-label">Status</label><select class="form-select" name="status"><option value="">Todos</option><option value="ativo" <?= $filters['status'] === 'ativo' ? 'selected' : ''; ?>>Ativo</option><option value="revogado" <?= $filters['status'] === 'revogado' ? 'selected' : ''; ?>>Revogado</option></select></div>
                    <div class="col-12 col-md-3 d-grid"><button class="btn btn-outline-success">Filtrar</button></div>
                </form>
            </div></div>

            <div class="card border-0 shadow-sm rounded-4"><div class="card-body p-4"><div class="table-responsive"><table class="table table-hover align-middle"><thead><tr><th>Nome</th><th>Usuário</th><th>Status</th><th>Expira</th><th>Último uso</th><th class="text-end">Ações</th></tr></thead><tbody>
            <?php if (empty($tokens)): ?><tr><td colspan="6" class="text-center text-secondary py-4">Nenhum token encontrado.</td></tr><?php endif; ?>
            <?php foreach ($tokens as $token): ?><tr><td><strong><?= e((string) $token['name']); ?></strong><small class="d-block text-secondary">ID <?= e((string) $token['id']); ?> | <?= e((string) ($token['abilities'] ?? '')); ?></small></td><td><?= e((string) $token['user_name']); ?><small class="d-block text-secondary"><?= e((string) $token['email']); ?></small></td><td><span class="badge <?= tokenBadge((string) $token['status']); ?>"><?= e((string) $token['status']); ?></span></td><td><?= e((string) ($token['expires_at'] ?? 'Sem expirar')); ?></td><td><?= e((string) ($token['last_used_at'] ?? 'Nunca')); ?></td><td class="text-end"><?php if ($token['status'] === 'ativo'): ?><form method="post" onsubmit="return confirm('Revogar este token?');"><input type="hidden" name="csrf_token" value="<?= e($csrfToken); ?>"><input type="hidden" name="action" value="revoke"><input type="hidden" name="id" value="<?= e((string) $token['id']); ?>"><button class="btn btn-sm btn-outline-danger">Revogar</button></form><?php endif; ?></td></tr><?php endforeach; ?>
            </tbody></table></div></div></div>
        </div>

        <div class="col-12 col-xl-4"><div class="card border-0 shadow-sm rounded-4"><div class="card-body p-4"><h3 class="h5 mb-3">Gerar token manual</h3><form method="post"><input type="hidden" name="csrf_token" value="<?= e($csrfToken); ?>"><input type="hidden" name="action" value="create"><label class="form-label">Usuário</label><select class="form-select mb-3" name="user_id" required><?php foreach ($users as $user): ?><option value="<?= e((string) $user['id']); ?>"><?= e((string) $user['name']); ?> (<?= e((string) $user['role']); ?>)</option><?php endforeach; ?></select><label class="form-label">Nome do token</label><input class="form-control mb-3" name="name" maxlength="120" placeholder="Ex.: App recepção" required><label class="form-label">Abilities</label><input class="form-control mb-3" name="abilities" value="*"><div class="form-text mb-3">Use vírgulas, ex.: patients:read,notifications:write. Nesta fase, as permissões de perfil ainda são a proteção principal.</div><label class="form-label">Expira em</label><input class="form-control mb-4" type="date" name="expires_at"><button class="btn btn-success w-100">Gerar token</button></form></div></div></div>
    </div>
</div>
