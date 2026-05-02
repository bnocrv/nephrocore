<?php
/** NephroCore - View de LGPD e Privacidade. */
declare(strict_types=1);

function privacyBadge(string $status): string
{
    return match ($status) {
        'ativo', 'aceito' => 'text-bg-success',
        'inativo', 'revogado' => 'text-bg-secondary',
        default => 'text-bg-light',
    };
}
?>
<div class="container-fluid px-0 privacy-module">
    <div class="d-flex flex-column flex-xl-row justify-content-between gap-3 mb-4">
        <div>
            <span class="eyebrow">LGPD e rastreabilidade</span>
            <h2 class="mb-1">Privacidade</h2>
            <p class="text-secondary mb-0">Auditoria de acessos, termos de consentimento e registros de aceite.</p>
        </div>
    </div>

    <?php if (!empty($flash)): ?>
        <div class="alert alert-<?= e((string) $flash['type']); ?>"><?= e((string) $flash['message']); ?></div>
    <?php endif; ?>

    <ul class="nav nav-pills mb-4">
        <li class="nav-item"><a class="nav-link <?= $tab === 'logs' ? 'active' : ''; ?>" href="privacy.php?tab=logs">Logs de Acesso</a></li>
        <li class="nav-item"><a class="nav-link <?= $tab === 'terms' ? 'active' : ''; ?>" href="privacy.php?tab=terms">Termos de Consentimento</a></li>
        <li class="nav-item"><a class="nav-link <?= $tab === 'consents' ? 'active' : ''; ?>" href="privacy.php?tab=consents">Consentimentos por Paciente</a></li>
    </ul>

    <?php if ($tab === 'logs'): ?>
        <div class="card border-0 shadow-sm rounded-4 mb-4"><div class="card-body p-4">
            <form class="row g-3 align-items-end" method="get" action="privacy.php">
                <input type="hidden" name="tab" value="logs">
                <div class="col-12 col-xl-3"><label class="form-label">Paciente</label><select class="form-select" name="patient_id"><option value="">Todos</option><?php foreach ($patients as $patient): ?><option value="<?= e((string) $patient['id']); ?>" <?= (int) $filters['patient_id'] === (int) $patient['id'] ? 'selected' : ''; ?>><?= e((string) $patient['full_name']); ?> <?= !empty($patient['cpf']) ? '- ' . e(maskCpf((string) $patient['cpf'])) : ''; ?></option><?php endforeach; ?></select></div>
                <div class="col-12 col-xl-3"><label class="form-label">Usuário</label><select class="form-select" name="user_id"><option value="">Todos</option><?php foreach ($users as $user): ?><option value="<?= e((string) $user['id']); ?>" <?= (int) $filters['user_id'] === (int) $user['id'] ? 'selected' : ''; ?>><?= e((string) $user['name']); ?> (<?= e((string) $user['role']); ?>)</option><?php endforeach; ?></select></div>
                <div class="col-6 col-xl-2"><label class="form-label">Início</label><input class="form-control" type="date" name="start_date" value="<?= e((string) $filters['start_date']); ?>"></div>
                <div class="col-6 col-xl-2"><label class="form-label">Fim</label><input class="form-control" type="date" name="end_date" value="<?= e((string) $filters['end_date']); ?>"></div>
                <div class="col-6 col-xl-1 d-grid"><button class="btn btn-outline-success">Filtrar</button></div>
                <div class="col-6 col-xl-1 d-grid"><a class="btn btn-success" href="privacy.php?<?= e(http_build_query($filters + ['tab' => 'logs', 'export' => 'access_logs_csv'])); ?>">CSV</a></div>
            </form>
        </div></div>

        <div class="card border-0 shadow-sm rounded-4"><div class="card-body p-4"><div class="table-responsive"><table class="table table-hover align-middle"><thead><tr><th>Data</th><th>Usuário</th><th>Paciente</th><th>Ação</th><th>IP</th><th>Página</th></tr></thead><tbody>
        <?php if (empty($logs)): ?><tr><td colspan="6" class="text-center text-secondary py-4">Nenhum acesso encontrado.</td></tr><?php endif; ?>
        <?php foreach ($logs as $log): ?><tr><td><?= e(date('d/m/Y H:i', strtotime((string) $log['created_at']))); ?></td><td><?= e((string) ($log['user_name'] ?? 'Não informado')); ?></td><td><?= e((string) $log['patient_name']); ?></td><td><span class="badge text-bg-primary"><?= e((string) $log['action']); ?></span></td><td><?= e((string) ($log['ip_address'] ?? '')); ?></td><td><?= e((string) ($log['page'] ?? '')); ?></td></tr><?php endforeach; ?>
        </tbody></table></div></div></div>
    <?php endif; ?>

    <?php if ($tab === 'terms'): ?>
        <div class="row g-4"><div class="col-12 col-xl-7"><div class="card border-0 shadow-sm rounded-4"><div class="card-body p-4"><h3 class="h5 mb-3">Termos cadastrados</h3><div class="table-responsive"><table class="table table-hover align-middle"><thead><tr><th>Título</th><th>Versão</th><th>Status</th><th>Criado por</th><th class="text-end">Ação</th></tr></thead><tbody><?php foreach ($terms as $term): ?><tr><td><strong><?= e((string) $term['title']); ?></strong><small class="d-block text-secondary"><?= e(substr((string) $term['content'], 0, 120)); ?>...</small></td><td><?= e((string) $term['version']); ?></td><td><span class="badge <?= privacyBadge((string) $term['status']); ?>"><?= e((string) $term['status']); ?></span></td><td><?= e((string) ($term['created_by_name'] ?? 'Não informado')); ?></td><td class="text-end"><form method="post"><input type="hidden" name="csrf_token" value="<?= e($csrfToken); ?>"><input type="hidden" name="tab" value="terms"><input type="hidden" name="action" value="update_term_status"><input type="hidden" name="id" value="<?= e((string) $term['id']); ?>"><input type="hidden" name="status" value="<?= $term['status'] === 'ativo' ? 'inativo' : 'ativo'; ?>"><button class="btn btn-sm btn-outline-primary"><?= $term['status'] === 'ativo' ? 'Inativar' : 'Ativar'; ?></button></form></td></tr><?php endforeach; ?></tbody></table></div></div></div></div><div class="col-12 col-xl-5"><div class="card border-0 shadow-sm rounded-4"><div class="card-body p-4"><h3 class="h5 mb-3">Novo termo</h3><form method="post"><input type="hidden" name="csrf_token" value="<?= e($csrfToken); ?>"><input type="hidden" name="tab" value="terms"><input type="hidden" name="action" value="create_term"><label class="form-label">Título</label><input class="form-control mb-3" name="title" maxlength="150" required><label class="form-label">Versão</label><input class="form-control mb-3" name="version" maxlength="30" placeholder="Ex.: 1.0" required><label class="form-label">Conteúdo</label><textarea class="form-control mb-4" name="content" rows="8" required></textarea><button class="btn btn-success w-100">Criar termo</button></form></div></div></div></div>
    <?php endif; ?>

    <?php if ($tab === 'consents'): ?>
        <div class="card border-0 shadow-sm rounded-4 mb-4"><div class="card-body p-4"><form class="row g-3 align-items-end" method="get"><input type="hidden" name="tab" value="consents"><div class="col-12 col-xl-8"><label class="form-label">Paciente</label><select class="form-select" name="consent_patient_id"><option value="">Selecione</option><?php foreach ($patients as $patient): ?><option value="<?= e((string) $patient['id']); ?>" <?= (int) $selectedPatientId === (int) $patient['id'] ? 'selected' : ''; ?>><?= e((string) $patient['full_name']); ?> <?= !empty($patient['cpf']) ? '- ' . e(maskCpf((string) $patient['cpf'])) : ''; ?></option><?php endforeach; ?></select></div><div class="col-12 col-xl-4 d-grid"><button class="btn btn-outline-success">Carregar consentimentos</button></div></form></div></div>
        <?php if ($selectedPatientId > 0): ?>
            <div class="row g-4"><div class="col-12 col-xl-5"><div class="card border-0 shadow-sm rounded-4"><div class="card-body p-4"><h3 class="h5 mb-3">Registrar aceite</h3><form method="post"><input type="hidden" name="csrf_token" value="<?= e($csrfToken); ?>"><input type="hidden" name="tab" value="consents"><input type="hidden" name="action" value="accept_consent"><input type="hidden" name="patient_id" value="<?= e((string) $selectedPatientId); ?>"><label class="form-label">Termo ativo</label><select class="form-select mb-4" name="consent_term_id" required><?php foreach ($activeTerms as $term): ?><option value="<?= e((string) $term['id']); ?>"><?= e((string) $term['title']); ?> v<?= e((string) $term['version']); ?></option><?php endforeach; ?></select><button class="btn btn-success w-100">Registrar aceite</button></form></div></div></div><div class="col-12 col-xl-7"><div class="card border-0 shadow-sm rounded-4"><div class="card-body p-4"><h3 class="h5 mb-3">Histórico do paciente</h3><div class="table-responsive"><table class="table table-hover align-middle"><thead><tr><th>Termo</th><th>Status</th><th>Aceito em</th><th>Revogado em</th><th class="text-end">Ação</th></tr></thead><tbody><?php if(empty($patientConsents)): ?><tr><td colspan="5" class="text-center text-secondary">Sem consentimentos.</td></tr><?php endif; ?><?php foreach ($patientConsents as $consent): ?><?php $status = (int) $consent['accepted'] === 1 ? 'aceito' : 'revogado'; ?><tr><td><strong><?= e((string) $consent['title']); ?></strong><small class="d-block text-secondary">v<?= e((string) $consent['version']); ?> | por <?= e((string) ($consent['created_by_name'] ?? 'Não informado')); ?></small></td><td><span class="badge <?= privacyBadge($status); ?>"><?= e($status); ?></span></td><td><?= e((string) ($consent['accepted_at'] ?? '-')); ?></td><td><?= e((string) ($consent['revoked_at'] ?? '-')); ?></td><td class="text-end"><?php if ((int) $consent['accepted'] === 1): ?><form method="post"><input type="hidden" name="csrf_token" value="<?= e($csrfToken); ?>"><input type="hidden" name="tab" value="consents"><input type="hidden" name="action" value="revoke_consent"><input type="hidden" name="patient_id" value="<?= e((string) $selectedPatientId); ?>"><input type="hidden" name="consent_id" value="<?= e((string) $consent['id']); ?>"><button class="btn btn-sm btn-outline-danger">Revogar</button></form><?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div></div></div></div></div>
        <?php endif; ?>
    <?php endif; ?>
</div>
