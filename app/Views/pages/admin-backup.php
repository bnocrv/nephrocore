<?php declare(strict_types=1); ?>
<div class="container-fluid px-0">
    <span class="eyebrow">Seguran</span>
    <h2>Backup do banco de dados</h2>
    <p class="text-secondary">Gere e baixe backups SQL. Acesso restrito a admin.</p>

    <?php if (!empty($message)): ?>
        <div class="alert alert-<?= e($message['type']); ?>"><?= e($message['text']); ?></div>
    <?php endif; ?>

    <form method="post" class="mb-4">
        <?= Csrf::inputField('backup'); ?>
        <button class="btn btn-success" type="submit">Gerar backup agora</button>
    </form>

    <div class="card border-0 shadow-sm rounded-4"><div class="card-body table-responsive">
        <table class="table table-hover"><thead><tr><th>Arquivo</th><th>Tamanho</th><th>Criado em</th><th class="text-end">Ação</th></tr></thead><tbody>
        <?php if (empty($backups)): ?><tr><td colspan="4" class="text-center text-secondary">Nenhum backup encontrado.</td></tr><?php endif; ?>
        <?php foreach ($backups as $backupFile): ?><?php $name = basename($backupFile); ?>
            <tr><td><?= e($name); ?></td><td><?= e(number_format(filesize($backupFile) / 1024, 2, ',', '.')); ?> KB</td><td><?= e(date('d/m/Y H:i:s', filemtime($backupFile))); ?></td><td class="text-end"><a class="btn btn-sm btn-outline-primary" href="admin-backup.php?download=<?= e($name); ?>">Download</a></td></tr>
        <?php endforeach; ?>
        </tbody></table>
    </div></div>
</div>