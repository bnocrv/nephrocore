<?php
/**
 * NephroCore - Layout principal.
 *
 * Todas as páginas autenticadas passam por este arquivo. O layout mantém
 * sidebar, header, breadcrumb, área de conteúdo e rodapé padronizados.
 */

declare(strict_types=1);

$menuItems = require BASE_PATH . '/config/permissions.php';
$currentRole = (string) ($_SESSION['user_role'] ?? '');
$currentUserName = (string) ($_SESSION['user_name'] ?? 'Usuário');
$currentPage = basename((string) ($_SERVER['SCRIPT_NAME'] ?? ''));
$currentMenuLabel = $pageTitle ?? 'NephroCore';
foreach ($menuItems as $item) {
    if (($item['url'] ?? '') === $currentPage) {
        $currentMenuLabel = (string) $item['label'];
        break;
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle ?? 'NephroCore'); ?> | NephroCore</title>
    <?= $extraHead ?? ''; ?>
    <link rel="stylesheet" href="<?= e(asset('css/app.css')); ?>">
</head>
<body>
    <div class="mobile-overlay" data-sidebar-close hidden></div>

    <div class="app-shell">
        <aside class="app-sidebar" id="appSidebar" aria-label="Menu principal">
            <div class="sidebar-brand">
                <span class="brand-mark">NC</span>
                <div>
                    <strong>NephroCore</strong>
                    <small>Clínica renal</small>
                </div>
                <button class="sidebar-close" type="button" data-sidebar-close aria-label="Fechar menu">×</button>
            </div>

            <nav class="sidebar-nav">
                <?php foreach ($menuItems as $item): ?>
                    <?php if (in_array($currentRole, $item['roles'], true)): ?>
                        <?php $isActive = $currentPage === $item['url']; ?>
                        <a class="<?= $isActive ? 'active' : ''; ?>" href="<?= e($item['url']); ?>">
                            <span><?= e($item['label']); ?></span>
                            <?php if (($item['url'] ?? '') === 'notifications.php'): ?>
                                <span class="sidebar-count js-notifications-count" data-notifications-count>0</span>
                            <?php endif; ?>
                        </a>
                    <?php endif; ?>
                <?php endforeach; ?>
            </nav>
        </aside>

        <header class="app-header">
            <div class="header-left">
                <button class="sidebar-toggle" type="button" data-sidebar-toggle aria-controls="appSidebar" aria-expanded="false">
                    <span></span><span></span><span></span>
                    <strong>Menu</strong>
                </button>
                <div>
                    <nav class="app-breadcrumb" aria-label="Breadcrumb">
                        <a href="dashboard.php">NephroCore</a>
                        <span>/</span>
                        <span><?= e($currentMenuLabel); ?></span>
                    </nav>
                    <h1><?= e($pageTitle ?? 'NephroCore'); ?></h1>
                </div>
            </div>

            <div class="header-actions">
                <a class="notification-bell" href="notifications.php" aria-label="Notificações">
                    <span aria-hidden="true">●</span>
                    Notificações
                    <span class="notification-count js-notifications-count" data-notifications-count>0</span>
                </a>
                <div class="user-chip" title="Usuário logado">
                    <span><?= e(substr($currentUserName, 0, 1)); ?></span>
                    <div>
                        <strong><?= e($currentUserName); ?></strong>
                        <small><?= e($currentRole ?: 'perfil'); ?></small>
                    </div>
                </div>
            </div>
        </header>

        <main class="app-main" id="mainContent">
            <?php
            // Carrega a página definida pelo arquivo público que chamou o layout.
            if (isset($contentView) && file_exists($contentView)) {
                require $contentView;
            }
            ?>
        </main>

        <footer class="app-footer">
            © 2026 Desenvolvido por Bruno Carvalho
        </footer>
    </div>

    <div class="confirm-modal" data-confirm-modal hidden>
        <div class="confirm-dialog" role="dialog" aria-modal="true" aria-labelledby="confirmTitle">
            <h2 id="confirmTitle">Confirmar ação</h2>
            <p data-confirm-message>Deseja continuar?</p>
            <div class="confirm-actions">
                <button type="button" class="btn btn-outline-secondary" data-confirm-cancel>Cancelar</button>
                <button type="button" class="btn btn-danger" data-confirm-ok>Confirmar</button>
            </div>
        </div>
    </div>

    <script src="<?= e(asset('js/app.js')); ?>"></script>
    <?= $extraScripts ?? ''; ?>
</body>
</html>
