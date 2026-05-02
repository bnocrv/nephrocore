<?php
/**
 * NephroCore - View do módulo de usuários.
 *
 * Esta tela usa Bootstrap 5 para listagem, formuls, badges e paginacao.
 */

declare(strict_types=1);

$editingUser = $editingUser ?? null;
$passwordUser = $passwordUser ?? null;
$isEditing = is_array($editingUser);
$formAction = $isEditing ? 'update' : 'create';
$formTitle = $isEditing ? 'Editar usuário' : 'Novo usuário';
$buttonText = $isEditing ? 'Salvar alterações' : 'Cadastrar usuário';
?>
<div class="container-fluid px-0 user-module">
    <div class="d-flex flex-column flex-xl-row justify-content-between gap-3 mb-4">
        <div>
            <span class="eyebrow">Administração</span>
            <h2 class="mb-1">Usuários</h2>
            <p class="text-secondary mb-0">Gerencie acessos sem excluir registros fisicamente.</p>
        </div>
        <a class="btn btn-success align-self-xl-start" href="users.php">Novo usuário</a>
    </div>

    <?php if (!empty($flash)): ?>
        <div class="alert alert-<?= e((string) $flash['type']); ?>" role="alert">
            <?= e((string) $flash['message']); ?>
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <div class="col-12 col-xxl-8">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body p-4">
                    <form class="row g-2 align-items-end mb-4" method="get" action="users.php">
                        <div class="col-12 col-md-9">
                            <label class="form-label" for="search">Buscar por nome ou email</label>
                            <input
                                class="form-control"
                                id="search"
                                type="search"
                                name="search"
                                value="<?= e($search); ?>"
                                placeholder="Ex.: Administrador ou admin@nephrocore.local"
                            >
                        </div>
                        <div class="col-12 col-md-3 d-grid">
                            <button class="btn btn-outline-success" type="submit">Buscar</button>
                        </div>
                    </form>

                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>Nome</th>
                                    <th>Email</th>
                                    <th>Perfil</th>
                                    <th>Status</th>
                                    <th>Último login</th>
                                    <th class="text-end">Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($users)): ?>
                                    <tr>
                                        <td colspan="6" class="text-center text-secondary py-4">Nenhum usuário encontrado.</td>
                                    </tr>
                                <?php endif; ?>

                                <?php foreach ($users as $user): ?>
                                    <?php
                                    $isCurrentUser = (int) ($_SESSION['user_id'] ?? 0) === (int) $user['id'];
                                    $nextStatus = $user['status'] === 'ativo' ? 'inativo' : 'ativo';
                                    ?>
                                    <tr>
                                        <td>
                                            <strong><?= e((string) $user['name']); ?></strong>
                                            <?php if ($isCurrentUser): ?>
                                                <span class="badge text-bg-info ms-1">Você</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= e((string) $user['email']); ?></td>
                                        <td><span class="badge text-bg-primary"><?= e((string) $user['role']); ?></span></td>
                                        <td>
                                            <span class="badge <?= $user['status'] === 'ativo' ? 'text-bg-success' : 'text-bg-secondary'; ?>">
                                                <?= e((string) $user['status']); ?>
                                            </span>
                                        </td>
                                        <td><?= e((string) ($user['last_login_at'] ?? 'Nunca')); ?></td>
                                        <td class="text-end">
                                            <div class="d-inline-flex gap-2 flex-wrap justify-content-end">
                                                <a class="btn btn-sm btn-outline-primary" href="users.php?action=edit&id=<?= e((string) $user['id']); ?>">Editar</a>
                                                <a class="btn btn-sm btn-outline-warning" href="users.php?action=password&id=<?= e((string) $user['id']); ?>">Senha</a>
                                                <form method="post" action="users.php" onsubmit="return confirm('Confirmar alteração de status');">
                                                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken); ?>">
                                                    <input type="hidden" name="action" value="change_status">
                                                    <input type="hidden" name="id" value="<?= e((string) $user['id']); ?>">
                                                    <input type="hidden" name="status" value="<?= e($nextStatus); ?>">
                                                    <button class="btn btn-sm <?= $nextStatus === 'inativo' ? 'btn-outline-secondary' : 'btn-outline-success'; ?>" type="submit">
                                                        <?= $nextStatus === 'inativo' ? 'Inativar' : 'Ativar'; ?>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mt-3">
                        <span class="text-secondary small">Total: <?= e((string) $total); ?> usuário(s)</span>

                        <nav aria-label="Paginação de usuários">
                            <ul class="pagination mb-0">
                                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                    <?php $query = http_build_query(['search' => $search, 'page' => $i]); ?>
                                    <li class="page-item <?= $i === $page ? 'active' : ''; ?>">
                                        <a class="page-link" href="users.php?<?= e($query); ?>"><?= e((string) $i); ?></a>
                                    </li>
                                <?php endfor; ?>
                            </ul>
                        </nav>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-xxl-4">
            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-body p-4">
                    <h3 class="h5 mb-3"><?= e($formTitle); ?></h3>
                    <form method="post" action="users.php" autocomplete="off">
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken); ?>">
                        <input type="hidden" name="action" value="<?= e($formAction); ?>">

                        <?php if ($isEditing): ?>
                            <input type="hidden" name="id" value="<?= e((string) $editingUser['id']); ?>">
                        <?php endif; ?>

                        <div class="mb-3">
                            <label class="form-label" for="name">Nome</label>
                            <input class="form-control" id="name" name="name" type="text" value="<?= e((string) ($editingUser['name'] ?? '')); ?>" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="email">Email</label>
                            <input class="form-control" id="email" name="email" type="email" value="<?= e((string) ($editingUser['email'] ?? '')); ?>" required>
                        </div>

                        <div class="row g-3">
                            <div class="col-12 col-md-6">
                                <label class="form-label" for="role">Perfil</label>
                                <select class="form-select" id="role" name="role" required>
                                    <?php foreach ($roles as $role): ?>
                                        <option value="<?= e($role); ?>" <?= (($editingUser['role'] ?? 'recepcao') === $role) ? 'selected' : ''; ?>><?= e($role); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="col-12 col-md-6">
                                <label class="form-label" for="status">Status</label>
                                <select class="form-select" id="status" name="status" required>
                                    <?php foreach ($statuses as $status): ?>
                                        <option value="<?= e($status); ?>" <?= (($editingUser['status'] ?? 'ativo') === $status) ? 'selected' : ''; ?>><?= e($status); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="mt-3 mb-4">
                            <label class="form-label" for="password">Senha <?= $isEditing ? '(opcional)' : ''; ?></label>
                            <input class="form-control" id="password" name="password" type="password" minlength="8" <?= $isEditing ? '' : 'required'; ?>>
                            <div class="form-text">Mínimo de 8 caracteres. A senha nunca é exibida pelo sistema.</div>
                        </div>

                        <div class="d-grid gap-2">
                            <button class="btn btn-success" type="submit"><?= e($buttonText); ?></button>
                            <?php if ($isEditing): ?>
                                <a class="btn btn-outline-secondary" href="users.php">Cancelar edição</a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>

            <?php if (is_array($passwordUser)): ?>
                <div class="card border-0 shadow-sm rounded-4">
                    <div class="card-body p-4">
                        <h3 class="h5 mb-1">Alterar senha</h3>
                        <p class="text-secondary small mb-3"><?= e((string) $passwordUser['name']); ?></p>
                        <form method="post" action="users.php">
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken); ?>">
                            <input type="hidden" name="action" value="change_password">
                            <input type="hidden" name="id" value="<?= e((string) $passwordUser['id']); ?>">

                            <div class="mb-3">
                                <label class="form-label" for="new-password">Nova senha</label>
                                <input class="form-control" id="new-password" name="password" type="password" minlength="8" required>
                            </div>

                            <div class="d-grid gap-2">
                                <button class="btn btn-warning" type="submit">Alterar senha</button>
                                <a class="btn btn-outline-secondary" href="users.php">Cancelar</a>
                            </div>
                        </form>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>