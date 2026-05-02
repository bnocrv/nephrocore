<?php
/**
 * NephroCore - View das sessões de diálise.
 *
 * A tela exibe filtros, listagem, detalhes e formulário clínico dividido.
 */

declare(strict_types=1);

$editingSession = $editingSession ?? null;
$viewingSession = $viewingSession ?? null;
$isEditing = is_array($editingSession);
$formAction = $isEditing ? 'update' : 'create';
$formTitle = $isEditing ? 'Editar sessão' : 'Nova sessão';
$buttonText = $isEditing ? 'Salvar alterações' : 'Cadastrar sessão';

function dsValue(?array $session, string $field): string
{
    return (string) ($session[$field] ?? '');
}

function dsBadge(string $status): string
{
    return match ($status) {
        'agendada' => 'text-bg-secondary',
        'em_andamento' => 'text-bg-primary',
        'concluida' => 'text-bg-success',
        'cancelada' => 'text-bg-danger',
        default => 'text-bg-light',
    };
}

function dsWeightLoss(?array $session): ?float
{
    if (!is_array($session) || $session['pre_weight'] === null || $session['post_weight'] === null) {
        return null;
    }
    return (float) $session['pre_weight'] - (float) $session['post_weight'];
}
?>
<div class="container-fluid px-0 dialysis-module">
    <div class="d-flex flex-column flex-xl-row justify-content-between gap-3 mb-4">
        <div>
            <span class="eyebrow">Hemodiálise</span>
            <h2 class="mb-1">Sessões de Diálise</h2>
            <p class="text-secondary mb-0">Registro e acompanhamento clínico das sessões dos pacientes.</p>
        </div>
        <a class="btn btn-success align-self-xl-start" href="dialysis-sessions.php">Nova sessão</a>
    </div>

    <?php if (!empty($flash)): ?>
        <div class="alert alert-<?= e((string) $flash['type']); ?>" role="alert"><?= e((string) $flash['message']); ?></div>
    <?php endif; ?>

    <?php if (is_array($viewingSession)): ?>
        <?php $loss = dsWeightLoss($viewingSession); ?>
        <div class="card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-body p-4">
                <div class="d-flex flex-column flex-lg-row justify-content-between gap-3 mb-3">
                    <div>
                        <span class="eyebrow">Detalhes clínicos</span>
                        <h3 class="mb-1"><?= e((string) $viewingSession['patient_name']); ?></h3>
                        <span class="badge <?= dsBadge((string) $viewingSession['status']); ?>"><?= e($statuses[$viewingSession['status']] ?? (string) $viewingSession['status']); ?></span>
                    </div>
                    <div class="d-flex gap-2 align-items-start">
                        <a class="btn btn-outline-success" target="_blank" href="pdf.php?type=session&id=<?= e((string) $viewingSession['id']); ?>">Gerar PDF</a>
                        <a class="btn btn-outline-primary" href="dialysis-sessions.php?action=edit&id=<?= e((string) $viewingSession['id']); ?>">Editar</a>
                        <a class="btn btn-outline-secondary" href="dialysis-sessions.php">Voltar</a>
                    </div>
                </div>

                <div class="row g-3">
                    <?php
                    $details = [
                        'Data' => $viewingSession['session_date'],
                        'Turno' => $shifts[$viewingSession['shift']] ?? $viewingSession['shift'],
                        'Máquina / Poltrona' => trim((string) (($viewingSession['machine_number'] ?? '') . ' / ' . ($viewingSession['chair_number'] ?? ''))),
                        'Início / Fim' => trim((string) (($viewingSession['start_time'] ?? '') . ' / ' . ($viewingSession['end_time'] ?? ''))),
                        'Peso pré / pós / seco' => trim((string) (($viewingSession['pre_weight'] ?? '') . ' / ' . ($viewingSession['post_weight'] ?? '') . ' / ' . ($viewingSession['dry_weight'] ?? ''))),
                        'Perda de peso' => $loss === null ? 'Não calculada' : number_format($loss, 2, ',', '.') . ' kg',
                        'PA inicial' => trim((string) (($viewingSession['systolic_pressure_start'] ?? '') . '/' . ($viewingSession['diastolic_pressure_start'] ?? ''))),
                        'PA final' => trim((string) (($viewingSession['systolic_pressure_end'] ?? '') . '/' . ($viewingSession['diastolic_pressure_end'] ?? ''))),
                        'FC inicial / final' => trim((string) (($viewingSession['heart_rate_start'] ?? '') . ' / ' . ($viewingSession['heart_rate_end'] ?? ''))),
                        'Temperatura inicial / final' => trim((string) (($viewingSession['temperature_start'] ?? '') . ' / ' . ($viewingSession['temperature_end'] ?? ''))),
                        'UF meta / atingida' => trim((string) (($viewingSession['ultrafiltration_goal'] ?? '') . ' / ' . ($viewingSession['ultrafiltration_achieved'] ?? ''))),
                        'Acesso' => trim((string) (($accessTypes[$viewingSession['access_type'] ?? ''] ?? ($viewingSession['access_type'] ?? '')) . ' - ' . ($viewingSession['access_location'] ?? ''))),
                        'Heparina' => $viewingSession['heparin_dose'] ?? 'Não informado',
                        'Dialisador' => $viewingSession['dialyzer'] ?? 'Não informado',
                        'Criado por' => $viewingSession['created_by_name'] ?? 'Não informado',
                        'Atualizado por' => $viewingSession['updated_by_name'] ?? 'Não informado',
                    ];
                    ?>
                    <?php foreach ($details as $label => $value): ?>
                        <div class="col-12 col-md-6 col-xl-4"><div class="p-3 bg-light rounded-3 h-100"><small class="text-secondary d-block"><?= e($label); ?></small><strong><?= e((string) ($value ?: 'Não informado')); ?></strong></div></div>
                    <?php endforeach; ?>
                </div>

                <div class="row g-3 mt-3">
                    <?php foreach (['Complicações' => 'complications', 'Notas de enfermagem' => 'nursing_notes', 'Notas médicas' => 'medical_notes'] as $label => $field): ?>
                        <div class="col-12"><div class="p-3 bg-light rounded-3"><small class="text-secondary d-block"><?= e($label); ?></small><p class="mb-0"><?= nl2br(e((string) ($viewingSession[$field] ?? 'Não informado'))); ?></p></div></div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-4">
            <form class="row g-3 align-items-end" method="get" action="dialysis-sessions.php">
                <div class="col-12 col-lg-4"><label class="form-label" for="search">Paciente</label><input class="form-control" id="search" name="search" value="<?= e($filters['search']); ?>" placeholder="Buscar por nome"></div>
                <div class="col-6 col-lg-2"><label class="form-label" for="date">Data</label><input class="form-control" id="date" name="date" type="date" value="<?= e($filters['date']); ?>"></div>
                <div class="col-6 col-lg-2"><label class="form-label" for="shift">Turno</label><select class="form-select" id="shift" name="shift"><option value="">Todos</option><?php foreach ($shifts as $key => $label): ?><option value="<?= e($key); ?>" <?= $filters['shift'] === $key ? 'selected' : ''; ?>><?= e($label); ?></option><?php endforeach; ?></select></div>
                <div class="col-6 col-lg-2"><label class="form-label" for="filter_status">Status</label><select class="form-select" id="filter_status" name="status"><option value="">Todos</option><?php foreach ($statuses as $key => $label): ?><option value="<?= e($key); ?>" <?= $filters['status'] === $key ? 'selected' : ''; ?>><?= e($label); ?></option><?php endforeach; ?></select></div>
                <div class="col-6 col-lg-2 d-grid"><button class="btn btn-outline-success" type="submit">Filtrar</button></div>
            </form>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-12 col-xxl-8">
            <div class="card border-0 shadow-sm rounded-4"><div class="card-body p-4">
                <div class="table-responsive"><table class="table table-hover align-middle"><thead><tr><th>Paciente</th><th>Data</th><th>Turno</th><th>Status</th><th>Peso</th><th class="text-end">Ações</th></tr></thead><tbody>
                <?php if (empty($sessions)): ?><tr><td colspan="6" class="text-center text-secondary py-4">Nenhuma sessão encontrada.</td></tr><?php endif; ?>
                <?php foreach ($sessions as $session): ?>
                    <?php $loss = dsWeightLoss($session); ?>
                    <tr>
                        <td><strong><?= e((string) $session['patient_name']); ?></strong><small class="text-secondary d-block">Máq. <?= e((string) ($session['machine_number'] ?? '-')); ?> | Poltrona <?= e((string) ($session['chair_number'] ?? '-')); ?></small></td>
                        <td><?= e((string) $session['session_date']); ?></td>
                        <td><?= e($shifts[$session['shift']] ?? (string) $session['shift']); ?></td>
                        <td><span class="badge <?= dsBadge((string) $session['status']); ?>"><?= e($statuses[$session['status']] ?? (string) $session['status']); ?></span></td>
                        <td><?= $loss === null ? 'Não calculado' : e(number_format($loss, 2, ',', '.') . ' kg'); ?></td>
                        <td class="text-end"><div class="d-inline-flex gap-2 flex-wrap justify-content-end">
                            <a class="btn btn-sm btn-outline-secondary" href="dialysis-sessions.php?action=view&id=<?= e((string) $session['id']); ?>">Detalhes</a>
                            <a class="btn btn-sm btn-outline-success" target="_blank" href="pdf.php?type=session&id=<?= e((string) $session['id']); ?>">PDF</a>
                            <a class="btn btn-sm btn-outline-primary" href="dialysis-sessions.php?action=edit&id=<?= e((string) $session['id']); ?>">Editar</a>
                            <form method="post" action="dialysis-sessions.php"><input type="hidden" name="csrf_token" value="<?= e($csrfToken); ?>"><input type="hidden" name="action" value="change_status"><input type="hidden" name="id" value="<?= e((string) $session['id']); ?>"><select class="form-select form-select-sm" name="status" onchange="this.form.submit()"><?php foreach ($statuses as $key => $label): ?><option value="<?= e($key); ?>" <?= $session['status'] === $key ? 'selected' : ''; ?>><?= e($label); ?></option><?php endforeach; ?></select></form>
                        </div></td>
                    </tr>
                <?php endforeach; ?>
                </tbody></table></div>
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mt-3"><span class="text-secondary small">Total: <?= e((string) $total); ?> sessão(ões)</span><nav><ul class="pagination mb-0"><?php for ($i=1; $i <= $totalPages; $i++): ?><?php $query = http_build_query($filters + ['page' => $i]); ?><li class="page-item <?= $i === $page ? 'active' : ''; ?>"><a class="page-link" href="dialysis-sessions.php?<?= e($query); ?>"><?= e((string) $i); ?></a></li><?php endfor; ?></ul></nav></div>
            </div></div>
        </div>

        <div class="col-12 col-xxl-4"><div class="card border-0 shadow-sm rounded-4"><div class="card-body p-4">
            <h3 class="h5 mb-3"><?= e($formTitle); ?></h3>
            <?php if ($isEditing && $editingSession['status'] === 'cancelada' && ($_SESSION['user_role'] ?? '') !== 'admin'): ?><div class="alert alert-danger">Sessão cancelada só pode ser editada por admin.</div><?php endif; ?>
            <form method="post" action="dialysis-sessions.php" class="js-dialysis-form">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken); ?>"><input type="hidden" name="action" value="<?= e($formAction); ?>"><?php if ($isEditing): ?><input type="hidden" name="id" value="<?= e((string) $editingSession['id']); ?>"><?php endif; ?>
                <h4 class="h6 mt-2">1. Dados da sessão</h4>
                <div class="mb-3"><label class="form-label">Paciente</label><select class="form-select" name="patient_id" required><option value="">Selecione</option><?php foreach ($patients as $patient): ?><option value="<?= e((string) $patient['id']); ?>" <?= (int) dsValue($editingSession, 'patient_id') === (int) $patient['id'] ? 'selected' : ''; ?>><?= e((string) $patient['full_name']); ?></option><?php endforeach; ?></select></div>
                <div class="row g-3"><div class="col-6"><label class="form-label">Data</label><input class="form-control" name="session_date" type="date" value="<?= e(dsValue($editingSession, 'session_date')); ?>" required></div><div class="col-6"><label class="form-label">Turno</label><select class="form-select" name="shift" required><option value="">Selecione</option><?php foreach ($shifts as $key => $label): ?><option value="<?= e($key); ?>" <?= dsValue($editingSession, 'shift') === $key ? 'selected' : ''; ?>><?= e($label); ?></option><?php endforeach; ?></select></div></div>
                <div class="row g-3 mt-0"><div class="col-6"><label class="form-label">Status</label><select class="form-select" name="status"><?php foreach ($statuses as $key => $label): ?><option value="<?= e($key); ?>" <?= (dsValue($editingSession, 'status') ?: 'agendada') === $key ? 'selected' : ''; ?>><?= e($label); ?></option><?php endforeach; ?></select></div><div class="col-3"><label class="form-label">Início</label><input class="form-control" name="start_time" type="time" value="<?= e(substr(dsValue($editingSession, 'start_time'),0,5)); ?>"></div><div class="col-3"><label class="form-label">Fim</label><input class="form-control" name="end_time" type="time" value="<?= e(substr(dsValue($editingSession, 'end_time'),0,5)); ?>"></div></div>
                <div class="row g-3 mt-0"><div class="col-6"><label class="form-label">Máquina</label><input class="form-control" name="machine_number" value="<?= e(dsValue($editingSession, 'machine_number')); ?>"></div><div class="col-6"><label class="form-label">Poltrona</label><input class="form-control" name="chair_number" value="<?= e(dsValue($editingSession, 'chair_number')); ?>"></div></div>
                <h4 class="h6 mt-4">2. Pesos</h4><div class="row g-3"><div class="col-4"><label class="form-label">Pré</label><input class="form-control js-pre-weight" name="pre_weight" type="number" step="0.01" min="0" value="<?= e(dsValue($editingSession, 'pre_weight')); ?>"></div><div class="col-4"><label class="form-label">Pós</label><input class="form-control js-post-weight" name="post_weight" type="number" step="0.01" min="0" value="<?= e(dsValue($editingSession, 'post_weight')); ?>"></div><div class="col-4"><label class="form-label">Seco</label><input class="form-control" name="dry_weight" type="number" step="0.01" min="0" value="<?= e(dsValue($editingSession, 'dry_weight')); ?>"></div></div><div class="form-text js-weight-loss">Perda de peso: não calculada</div>
                <h4 class="h6 mt-4">3. Sinais vitais iniciais</h4><div class="row g-3"><div class="col-4"><label class="form-label">PAS</label><input class="form-control js-sys-start" name="systolic_pressure_start" type="number" value="<?= e(dsValue($editingSession, 'systolic_pressure_start')); ?>"></div><div class="col-4"><label class="form-label">PAD</label><input class="form-control" name="diastolic_pressure_start" type="number" value="<?= e(dsValue($editingSession, 'diastolic_pressure_start')); ?>"></div><div class="col-4"><label class="form-label">FC</label><input class="form-control" name="heart_rate_start" type="number" value="<?= e(dsValue($editingSession, 'heart_rate_start')); ?>"></div></div><div class="row g-3 mt-0"><div class="col-6"><label class="form-label">Temp.</label><input class="form-control js-temp-start" name="temperature_start" type="number" step="0.1" value="<?= e(dsValue($editingSession, 'temperature_start')); ?>"></div></div>
                <h4 class="h6 mt-4">4. Sinais vitais finais</h4><div class="row g-3"><div class="col-4"><label class="form-label">PAS</label><input class="form-control js-sys-end" name="systolic_pressure_end" type="number" value="<?= e(dsValue($editingSession, 'systolic_pressure_end')); ?>"></div><div class="col-4"><label class="form-label">PAD</label><input class="form-control" name="diastolic_pressure_end" type="number" value="<?= e(dsValue($editingSession, 'diastolic_pressure_end')); ?>"></div><div class="col-4"><label class="form-label">FC</label><input class="form-control" name="heart_rate_end" type="number" value="<?= e(dsValue($editingSession, 'heart_rate_end')); ?>"></div></div><div class="row g-3 mt-0"><div class="col-6"><label class="form-label">Temp.</label><input class="form-control js-temp-end" name="temperature_end" type="number" step="0.1" value="<?= e(dsValue($editingSession, 'temperature_end')); ?>"></div></div>
                <div class="js-clinical-alerts mt-3"></div>
                <h4 class="h6 mt-4">5. Dados técnicos da diálise</h4><div class="row g-3"><div class="col-6"><label class="form-label">UF meta</label><input class="form-control" name="ultrafiltration_goal" type="number" step="0.01" min="0" value="<?= e(dsValue($editingSession, 'ultrafiltration_goal')); ?>"></div><div class="col-6"><label class="form-label">UF atingida</label><input class="form-control" name="ultrafiltration_achieved" type="number" step="0.01" min="0" value="<?= e(dsValue($editingSession, 'ultrafiltration_achieved')); ?>"></div></div>
                <div class="row g-3 mt-0"><div class="col-6"><label class="form-label">Heparina</label><input class="form-control" name="heparin_dose" value="<?= e(dsValue($editingSession, 'heparin_dose')); ?>"></div><div class="col-6"><label class="form-label">Dialisador</label><input class="form-control" name="dialyzer" value="<?= e(dsValue($editingSession, 'dialyzer')); ?>"></div></div>
                <div class="row g-3 mt-0"><div class="col-6"><label class="form-label">Acesso</label><select class="form-select" name="access_type"><option value="">Selecione</option><?php foreach ($accessTypes as $key => $label): ?><option value="<?= e($key); ?>" <?= dsValue($editingSession, 'access_type') === $key ? 'selected' : ''; ?>><?= e($label); ?></option><?php endforeach; ?></select></div><div class="col-6"><label class="form-label">Local</label><input class="form-control" name="access_location" value="<?= e(dsValue($editingSession, 'access_location')); ?>"></div></div>
                <h4 class="h6 mt-4">6. Observações</h4><div class="mb-3"><label class="form-label">Complicações</label><textarea class="form-control" name="complications" rows="2"><?= e(dsValue($editingSession, 'complications')); ?></textarea></div><div class="mb-3"><label class="form-label">Notas de enfermagem</label><textarea class="form-control" name="nursing_notes" rows="2"><?= e(dsValue($editingSession, 'nursing_notes')); ?></textarea></div><div class="mb-4"><label class="form-label">Notas médicas</label><textarea class="form-control" name="medical_notes" rows="2"><?= e(dsValue($editingSession, 'medical_notes')); ?></textarea></div>
                <button class="btn btn-success w-100" type="submit"><?= e($buttonText); ?></button><?php if ($isEditing): ?><a class="btn btn-outline-secondary w-100 mt-2" href="dialysis-sessions.php">Cancelar edição</a><?php endif; ?>
            </form>
        </div></div></div>
    </div>
</div>
