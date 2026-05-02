<?php
/**
 * NephroCore - View do Prontuário Eletrônico.
 *
 * Esta tela mostra o histórico do paciente e permite adicionar novos registros.
 */

declare(strict_types=1);

function recordTypeBadgeClass(string $type): string
{
    return match ($type) {
        'evolucao_medica' => 'text-bg-primary',
        'evolucao_enfermagem' => 'text-bg-success',
        'observacao' => 'text-bg-secondary',
        'prescricao' => 'text-bg-warning',
        default => 'text-bg-light',
    };
}
?>
<div class="container-fluid px-0 medical-record-module">
    <div class="d-flex flex-column flex-xl-row justify-content-between gap-3 mb-4">
        <div>
            <span class="eyebrow">Prontuário Eletrônico</span>
            <h2 class="mb-1">Prontuário</h2>
            <p class="text-secondary mb-0">Histórico assistencial imutável por paciente.</p>
        </div>
    </div>

    <?php if (!empty($flash)): ?>
        <div class="alert alert-<?= e((string) $flash['type']); ?>" role="alert">
            <?= e((string) $flash['message']); ?>
        </div>
    <?php endif; ?>

    <div class="alert alert-warning" role="alert">
        <strong>Aviso:</strong> Registros não podem ser editados ou excluídos após criação.
    </div>

    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-4">
            <form class="row g-3 align-items-end" method="get" action="medical-records.php">
                <div class="col-12 col-lg-7">
                    <label class="form-label" for="patient_id">Selecionar paciente</label>
                    <select class="form-select" id="patient_id" name="patient_id" required>
                        <option value="">Selecione um paciente</option>
                        <?php foreach ($patients as $patient): ?>
                            <option value="<?= e((string) $patient['id']); ?>" <?= ((int) ($selectedPatient['id'] ?? 0) === (int) $patient['id']) ? 'selected' : ''; ?>>
                                <?= e((string) $patient['full_name']); ?>
                                <?php if (!empty($patient['cpf'])): ?>
                                    - CPF <?= e(maskCpf((string) $patient['cpf'])); ?>
                                <?php endif; ?>
                                <?php if (!empty($patient['status'])): ?>
                                    (<?= e((string) $patient['status']); ?>)
                                <?php endif; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-12 col-lg-3">
                    <label class="form-label" for="type">Filtrar por tipo</label>
                    <select class="form-select" id="type" name="type">
                        <option value="">Todos os tipos</option>
                        <?php foreach ($recordTypes as $type => $label): ?>
                            <option value="<?= e($type); ?>" <?= $filterType === $type ? 'selected' : ''; ?>><?= e($label); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-12 col-lg-2 d-grid">
                    <button class="btn btn-outline-success" type="submit">Carregar</button>
                </div>
            </form>
        </div>
    </div>

    <?php if (is_array($selectedPatient)): ?>
        <section class="page-hero mb-4">
            <span class="eyebrow">Paciente selecionado</span>
            <h2><?= e((string) $selectedPatient['full_name']); ?></h2>
            <p>
                CPF: <strong><?= e((string) ($selectedPatient['cpf'] ?? 'Não informado')); ?></strong>
                | CNS: <strong><?= e((string) ($selectedPatient['cns'] ?? 'Não informado')); ?></strong>
                | Status: <strong><?= e((string) $selectedPatient['status']); ?></strong>
            </p>
            <p class="mt-3 mb-0">
                <a class="btn btn-success" target="_blank" href="pdf.php?type=medical_record&patient_id=<?= e((string) $selectedPatient['id']); ?>&record_type=<?= e($filterType); ?>">Exportar PDF</a>
            </p>
        </section>

        <div class="row g-4">
            <div class="col-12 col-xl-4">
                <div class="card border-0 shadow-sm rounded-4">
                    <div class="card-body p-4">
                        <h3 class="h5 mb-3">Novo registro</h3>
                        <form method="post" action="medical-records.php">
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken); ?>">
                            <input type="hidden" name="patient_id" value="<?= e((string) $selectedPatient['id']); ?>">
                            <input type="hidden" name="filter_type" value="<?= e($filterType); ?>">

                            <div class="mb-3">
                                <label class="form-label" for="record_type">Tipo</label>
                                <select class="form-select" id="record_type" name="record_type" required>
                                    <?php foreach ($recordTypes as $type => $label): ?>
                                        <option value="<?= e($type); ?>"><?= e($label); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="mb-4">
                                <label class="form-label" for="description">Descrição</label>
                                <textarea class="form-control" id="description" name="description" rows="8" required placeholder="Descreva a evolução, observação ou prescrição..."></textarea>
                                <div class="form-text">Depois de salvo, este registro não poderá ser editado ou excluído.</div>
                            </div>

                            <button class="btn btn-success w-100" type="submit">Salvar registro</button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-12 col-xl-8">
                <div class="card border-0 shadow-sm rounded-4">
                    <div class="card-body p-4">
                        <h3 class="h5 mb-4">Histórico completo</h3>

                        <?php if (empty($records)): ?>
                            <p class="text-secondary mb-0">Nenhum registro encontrado para este paciente.</p>
                        <?php endif; ?>

                        <div class="medical-timeline">
                            <?php foreach ($records as $record): ?>
                                <article class="timeline-item">
                                    <div class="d-flex flex-column flex-md-row justify-content-between gap-2 mb-2">
                                        <div>
                                            <span class="badge <?= recordTypeBadgeClass((string) $record['record_type']); ?>">
                                                <?= e($recordTypes[$record['record_type']] ?? (string) $record['record_type']); ?>
                                            </span>
                                            <strong class="ms-md-2 d-block d-md-inline mt-2 mt-md-0">
                                                <?= e((string) $record['professional_name']); ?>
                                            </strong>
                                            <small class="text-secondary">(<?= e((string) $record['professional_role']); ?>)</small>
                                        </div>
                                        <small class="text-secondary"><?= e((string) $record['created_at']); ?></small>
                                    </div>
                                    <p class="mb-0 timeline-description"><?= nl2br(e((string) $record['description'])); ?></p>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php else: ?>
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body p-4 text-center text-secondary">
                Selecione um paciente para visualizar ou adicionar registros ao prontuário.
            </div>
        </div>
    <?php endif; ?>
</div>
