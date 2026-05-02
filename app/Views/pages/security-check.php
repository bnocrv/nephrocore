<?php declare(strict_types=1); ?>
<div class="container-fluid px-0">
    <span class="eyebrow">Checklist</span>
    <h2>Security Check</h2>
    <p class="text-secondary">Informações técnicas seguras, sem credenciais ou dados sensíveis.</p>
    <div class="card border-0 shadow-sm rounded-4"><div class="card-body table-responsive">
        <table class="table table-hover"><tbody>
        <?php foreach ($checks as $label => $ok): ?>
            <tr><td><?= e($label); ?></td><td><span class="badge <?= $ok ? 'text-bg-success' : 'text-bg-danger'; ?>"><?= $ok ? 'OK' : 'Atenção'; ?></span></td></tr>
        <?php endforeach; ?>
            <tr><td>Role atual</td><td><?= e($currentRole); ?></td></tr>
            <tr><td>Versão PHP</td><td><?= e($phpVersion); ?></td></tr>
        </tbody></table>
    </div></div>
</div>