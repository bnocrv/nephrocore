<?php
/**
 * NephroCore - View generica para paginas placeholder.
 *
 * Ela mostra uma mensagem simples enquanto o módulo real ainda não foi criado.
 */

declare(strict_types=1);

$moduleTitle = (string) ($moduleTitle ?? 'Modulo');
$moduleDescription = (string) ($moduleDescription ?? 'Esta area sera implementada nas proximas etapas.');
?>
<section class="page-hero">
    <span class="eyebrow">Modulo protegido</span>
    <h2><?= e($moduleTitle); ?></h2>
    <p><?= e($moduleDescription); ?></p>
</section>

<section class="dashboard-grid" aria-label="Informacoes do modulo">
    <article class="dashboard-card">
        <div class="card-topline">
            <h3>Acesso autorizado</h3>
            <span><?= e((string) ($_SESSION['user_role'] ?? 'perfil')); ?></span>
        </div>
        <p>Esta página validou permissão no backend com RoleMiddleware antes de exibir o conteúdo.</p>
    </article>
</section>
