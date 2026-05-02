<?php
/**
 * NephroCore - Dashboard autenticado.
 *
 * Esta tela usa dados gravados na sessão após o login.
 */

declare(strict_types=1);

$userName = (string) ($_SESSION['user_name'] ?? 'Usuário');
$userRole = (string) ($_SESSION['user_role'] ?? '');
?>
<section class="page-hero">
    <span class="eyebrow">á segura</span>
    <h2>Bem-vindo, <?= e($userName); ?></h2>
    <p>Perfil: <strong><?= e($userRole); ?></strong></p>
</section>

<section class="dashboard-grid" aria-label="Ms do sistema">
    <article class="dashboard-card">
        <div class="card-topline">
            <h3>Sessão ativa</h3>
            <span>Online</span>
        </div>
        <p>Seu acesso foi validado com email, senha criptografada e sessão segura.</p>
        <form method="post" action="logout.php">
            <button class="logout-button" type="submit">Sair do sistema</button>
        </form>
    </article>

    <article class="dashboard-card">
        <div class="card-topline">
            <h3>Auditoria</h3>
            <span>Ativa</span>
        </div>
        <p>O login foi registrado em audit_logs com usuário, IP e navegador.</p>
    </article>

    <article class="dashboard-card">
        <div class="card-topline">
            <h3>Proximos ms</h3>
            <span>Base pronta</span>
        </div>
        <p>Agora podemos evoluir pacientes, sessões de diálise, estoque e relatórios.</p>
    </article>
</section>