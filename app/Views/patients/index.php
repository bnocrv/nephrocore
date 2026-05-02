<?php
/**
 * NephroCore - View do módulo de pacientes.
 *
 * Esta tela contém listagem, busca, paginação, formulário e detalhes.
 */

declare(strict_types=1);

$editingPatient = $editingPatient ?? null;
$viewingPatient = $viewingPatient ?? null;
$isEditing = is_array($editingPatient);
$formAction = $isEditing ? 'update' : 'create';
$formTitle = $isEditing ? 'Editar paciente' : 'Novo paciente';
$buttonText = $isEditing ? 'Salvar alterações' : 'Cadastrar paciente';

function patientValue(?array $patient, string $field): string
{
    return (string) ($patient[$field] ?? '');
}

function statusBadgeClass(string $status): string
{
    return match ($status) {
        'ativo' => 'text-bg-success',
        'inativo' => 'text-bg-secondary',
        'obito' => 'text-bg-dark',
        'transferido' => 'text-bg-warning',
        default => 'text-bg-light',
    };
}
?>
<div class="container-fluid px-0 patient-module">
    <div class="d-flex flex-column flex-xl-row justify-content-between gap-3 mb-4">
        <div>
            <span class="eyebrow">Cadastro assistencial</span>
            <h2 class="mb-1">Pacientes</h2>
            <p class="text-secondary mb-0">Cadastro administrativo do paciente. Prontuário será criado em etapa futura.</p>
        </div>
        <a class="btn btn-success align-self-xl-start" href="patients.php">Novo paciente</a>
    </div>

    <?php if (!empty($flash)): ?>
        <div class="alert alert-<?= e((string) $flash['type']); ?>" role="alert">
            <?= e((string) $flash['message']); ?>
        </div>
    <?php endif; ?>

    <?php if (is_array($viewingPatient)): ?>
        <div class="card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-body p-4">
                <div class="d-flex flex-column flex-lg-row justify-content-between gap-3 mb-3">
                    <div>
                        <span class="eyebrow">Detalhes</span>
                        <h3 class="mb-1"><?= e((string) $viewingPatient['full_name']); ?></h3>
                        <span class="badge <?= statusBadgeClass((string) $viewingPatient['status']); ?>"><?= e((string) $viewingPatient['status']); ?></span>
                    </div>
                    <div class="d-flex gap-2 align-items-start">
                        <a class="btn btn-outline-success" target="_blank" href="pdf.php?type=patient&id=<?= e((string) $viewingPatient['id']); ?>">Gerar PDF</a>
                        <a class="btn btn-outline-primary" href="patients.php?action=edit&id=<?= e((string) $viewingPatient['id']); ?>">Editar</a>
                        <a class="btn btn-outline-secondary" href="patients.php">Voltar</a>
                    </div>
                </div>

                <div class="row g-3">
                    <?php
                    $details = [
                        'CPF' => $viewingPatient['cpf'] ?? 'Não informado',
                        'CNS' => $viewingPatient['cns'] ?? 'Não informado',
                        'Nascimento' => $viewingPatient['birth_date'] ?? '',
                        'Sexo' => $viewingPatient['gender'] ?? '',
                        'Telefone' => $viewingPatient['phone'] ?? 'Não informado',
                        'Email' => $viewingPatient['email'] ?? 'Não informado',
                        'Nome da mãe' => $viewingPatient['mother_name'] ?? 'Não informado',
                        'Contato de emergência' => $viewingPatient['emergency_contact_name'] ?? 'Não informado',
                        'Telefone emergência' => $viewingPatient['emergency_contact_phone'] ?? 'Não informado',
                        'CEP' => $viewingPatient['zip_code'] ?? 'Não informado',
                        'Endereço' => trim((string) (($viewingPatient['address'] ?? '') . ', ' . ($viewingPatient['number'] ?? ''))),
                        'Complemento' => $viewingPatient['complement'] ?? 'Não informado',
                        'Bairro' => $viewingPatient['neighborhood'] ?? 'Não informado',
                        'Cidade/UF' => trim((string) (($viewingPatient['city'] ?? '') . ' / ' . ($viewingPatient['state'] ?? ''))),
                        'Criado por' => $viewingPatient['created_by_name'] ?? 'Não informado',
                        'Atualizado por' => $viewingPatient['updated_by_name'] ?? 'Não informado',
                    ];
                    ?>
                    <?php foreach ($details as $label => $value): ?>
                        <div class="col-12 col-md-6 col-xl-4">
                            <div class="p-3 bg-light rounded-3 h-100">
                                <small class="text-secondary d-block"><?= e($label); ?></small>
                                <strong><?= e((string) ($value ?: 'Não informado')); ?></strong>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <hr class="my-4">
                <div class="row g-4">
                    <div class="col-12 col-xl-5">
                        <h4 class="h6">Registrar consentimento</h4>
                        <?php if (empty($activeConsentTerms)): ?>
                            <p class="text-secondary mb-0">Nenhum termo ativo cadastrado.</p>
                        <?php else: ?>
                            <form method="post" action="patients.php">
                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken); ?>">
                                <input type="hidden" name="action" value="accept_consent">
                                <input type="hidden" name="patient_id" value="<?= e((string) $viewingPatient['id']); ?>">
                                <div class="input-group">
                                    <select class="form-select" name="consent_term_id" required>
                                        <?php foreach ($activeConsentTerms as $term): ?>
                                            <option value="<?= e((string) $term['id']); ?>"><?= e((string) $term['title']); ?> v<?= e((string) $term['version']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button class="btn btn-success" type="submit">Registrar aceite</button>
                                </div>
                            </form>
                        <?php endif; ?>
                    </div>
                    <div class="col-12 col-xl-7">
                        <h4 class="h6">Consentimentos vinculados</h4>
                        <div class="table-responsive">
                            <table class="table table-sm align-middle">
                                <thead><tr><th>Termo</th><th>Status</th><th>Aceite</th><th class="text-end">Ação</th></tr></thead>
                                <tbody>
                                <?php if (empty($patientConsents)): ?><tr><td colspan="4" class="text-secondary text-center">Sem consentimentos.</td></tr><?php endif; ?>
                                <?php foreach ($patientConsents as $consent): ?>
                                    <?php $accepted = (int) $consent['accepted'] === 1; ?>
                                    <tr>
                                        <td><?= e((string) $consent['title']); ?><small class="d-block text-secondary">v<?= e((string) $consent['version']); ?></small></td>
                                        <td><span class="badge <?= $accepted ? 'text-bg-success' : 'text-bg-secondary'; ?>"><?= $accepted ? 'aceito' : 'revogado'; ?></span></td>
                                        <td><?= e((string) ($consent['accepted_at'] ?? '-')); ?></td>
                                        <td class="text-end">
                                            <?php if ($accepted): ?>
                                                <form method="post" action="patients.php">
                                                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken); ?>">
                                                    <input type="hidden" name="action" value="revoke_consent">
                                                    <input type="hidden" name="patient_id" value="<?= e((string) $viewingPatient['id']); ?>">
                                                    <input type="hidden" name="consent_id" value="<?= e((string) $consent['id']); ?>">
                                                    <button class="btn btn-sm btn-outline-danger" type="submit">Revogar</button>
                                                </form>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <div class="col-12 col-xxl-8">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body p-4">
                    <form class="row g-2 align-items-end mb-4" method="get" action="patients.php">
                        <div class="col-12 col-md-9">
                            <label class="form-label" for="search">Buscar por nome, CPF ou CNS</label>
                            <input class="form-control" id="search" type="search" name="search" value="<?= e($search); ?>" placeholder="Ex.: Maria, 000.000.000-00 ou CNS">
                        </div>
                        <div class="col-12 col-md-3 d-grid">
                            <button class="btn btn-outline-success" type="submit">Buscar</button>
                        </div>
                    </form>

                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>Paciente</th>
                                    <th>CPF</th>
                                    <th>CNS</th>
                                    <th>Nascimento</th>
                                    <th>Status</th>
                                    <th class="text-end">Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($patients)): ?>
                                    <tr>
                                        <td colspan="6" class="text-center text-secondary py-4">Nenhum paciente encontrado.</td>
                                    </tr>
                                <?php endif; ?>

                                <?php foreach ($patients as $patient): ?>
                                    <tr>
                                        <td>
                                            <strong><?= e((string) $patient['full_name']); ?></strong>
                                            <small class="text-secondary d-block"><?= e((string) (($patient['city'] ?? '') . (($patient['state'] ?? '') ? ' / ' . $patient['state'] : ''))); ?></small>
                                        </td>
                                        <td><?= e(maskCpf((string) ($patient['cpf'] ?? ''))); ?></td>
                                        <td><?= e((string) ($patient['cns'] ?? '')); ?></td>
                                        <td><?= e((string) $patient['birth_date']); ?></td>
                                        <td><span class="badge <?= statusBadgeClass((string) $patient['status']); ?>"><?= e((string) $patient['status']); ?></span></td>
                                        <td class="text-end">
                                            <div class="d-inline-flex gap-2 flex-wrap justify-content-end">
                                                <a class="btn btn-sm btn-outline-secondary" href="patients.php?action=view&id=<?= e((string) $patient['id']); ?>">Detalhes</a>
                                                <a class="btn btn-sm btn-outline-success" target="_blank" href="pdf.php?type=patient&id=<?= e((string) $patient['id']); ?>">PDF</a>
                                                <a class="btn btn-sm btn-outline-primary" href="patients.php?action=edit&id=<?= e((string) $patient['id']); ?>">Editar</a>
                                                <form method="post" action="patients.php">
                                                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken); ?>">
                                                    <input type="hidden" name="action" value="change_status">
                                                    <input type="hidden" name="id" value="<?= e((string) $patient['id']); ?>">
                                                    <select class="form-select form-select-sm" name="status" onchange="this.form.submit()" aria-label="Alterar status">
                                                        <?php foreach ($statuses as $status): ?>
                                                            <option value="<?= e($status); ?>" <?= $patient['status'] === $status ? 'selected' : ''; ?>><?= e($status); ?></option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mt-3">
                        <span class="text-secondary small">Total: <?= e((string) $total); ?> paciente(s)</span>
                        <nav aria-label="Pção de pacientes">
                            <ul class="pagination mb-0">
                                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                    <?php $query = http_build_query(['search' => $search, 'page' => $i]); ?>
                                    <li class="page-item <?= $i === $page ? 'active' : ''; ?>">
                                        <a class="page-link" href="patients.php?<?= e($query); ?>"><?= e((string) $i); ?></a>
                                    </li>
                                <?php endfor; ?>
                            </ul>
                        </nav>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-xxl-4">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body p-4">
                    <h3 class="h5 mb-3"><?= e($formTitle); ?></h3>
                    <form method="post" action="patients.php" autocomplete="off">
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken); ?>">
                        <input type="hidden" name="action" value="<?= e($formAction); ?>">
                        <?php if ($isEditing): ?>
                            <input type="hidden" name="id" value="<?= e((string) $editingPatient['id']); ?>">
                        <?php endif; ?>

                        <div class="mb-3">
                            <label class="form-label" for="full_name">Nome completo</label>
                            <input class="form-control" id="full_name" name="full_name" type="text" value="<?= e(patientValue($editingPatient, 'full_name')); ?>" required>
                        </div>

                        <div class="row g-3">
                            <div class="col-12 col-md-6">
                                <label class="form-label" for="cpf">CPF</label>
                                <input class="form-control js-cpf" id="cpf" name="cpf" type="text" value="<?= e(patientValue($editingPatient, 'cpf')); ?>" maxlength="14">
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label" for="cns">CNS</label>
                                <input class="form-control" id="cns" name="cns" type="text" value="<?= e(patientValue($editingPatient, 'cns')); ?>" maxlength="20">
                            </div>
                        </div>

                        <div class="row g-3 mt-0">
                            <div class="col-12 col-md-6">
                                <label class="form-label" for="birth_date">Data de nascimento</label>
                                <input class="form-control" id="birth_date" name="birth_date" type="date" value="<?= e(patientValue($editingPatient, 'birth_date')); ?>" required>
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label" for="gender">Sexo</label>
                                <select class="form-select" id="gender" name="gender" required>
                                    <option value="">Selecione</option>
                                    <?php foreach ($genders as $gender): ?>
                                        <option value="<?= e($gender); ?>" <?= patientValue($editingPatient, 'gender') === $gender ? 'selected' : ''; ?>><?= e($gender); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="row g-3 mt-0">
                            <div class="col-12 col-md-6">
                                <label class="form-label" for="phone">Telefone</label>
                                <input class="form-control js-phone" id="phone" name="phone" type="text" value="<?= e(patientValue($editingPatient, 'phone')); ?>" maxlength="20">
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label" for="email">Email</label>
                                <input class="form-control" id="email" name="email" type="email" value="<?= e(patientValue($editingPatient, 'email')); ?>">
                            </div>
                        </div>

                        <div class="mb-3 mt-3">
                            <label class="form-label" for="mother_name">Nome da mãe</label>
                            <input class="form-control" id="mother_name" name="mother_name" type="text" value="<?= e(patientValue($editingPatient, 'mother_name')); ?>">
                        </div>

                        <div class="row g-3">
                            <div class="col-12 col-md-6">
                                <label class="form-label" for="emergency_contact_name">Contato emergência</label>
                                <input class="form-control" id="emergency_contact_name" name="emergency_contact_name" type="text" value="<?= e(patientValue($editingPatient, 'emergency_contact_name')); ?>">
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label" for="emergency_contact_phone">Telefone emergência</label>
                                <input class="form-control js-phone" id="emergency_contact_phone" name="emergency_contact_phone" type="text" value="<?= e(patientValue($editingPatient, 'emergency_contact_phone')); ?>" maxlength="20">
                            </div>
                        </div>

                        <hr class="my-4">

                        <div class="row g-3">
                            <div class="col-12 col-md-4">
                                <label class="form-label" for="zip_code">CEP</label>
                                <input class="form-control js-cep" id="zip_code" name="zip_code" type="text" value="<?= e(patientValue($editingPatient, 'zip_code')); ?>" maxlength="10">
                            </div>
                            <div class="col-12 col-md-8">
                                <label class="form-label" for="address">Endereço</label>
                                <input class="form-control" id="address" name="address" type="text" value="<?= e(patientValue($editingPatient, 'address')); ?>">
                            </div>
                        </div>

                        <div class="row g-3 mt-0">
                            <div class="col-6 col-md-4">
                                <label class="form-label" for="number">Número</label>
                                <input class="form-control" id="number" name="number" type="text" value="<?= e(patientValue($editingPatient, 'number')); ?>">
                            </div>
                            <div class="col-6 col-md-8">
                                <label class="form-label" for="complement">Complemento</label>
                                <input class="form-control" id="complement" name="complement" type="text" value="<?= e(patientValue($editingPatient, 'complement')); ?>">
                            </div>
                        </div>

                        <div class="row g-3 mt-0">
                            <div class="col-12 col-md-5">
                                <label class="form-label" for="neighborhood">Bairro</label>
                                <input class="form-control" id="neighborhood" name="neighborhood" type="text" value="<?= e(patientValue($editingPatient, 'neighborhood')); ?>">
                            </div>
                            <div class="col-8 col-md-5">
                                <label class="form-label" for="city">Cidade</label>
                                <input class="form-control" id="city" name="city" type="text" value="<?= e(patientValue($editingPatient, 'city')); ?>">
                            </div>
                            <div class="col-4 col-md-2">
                                <label class="form-label" for="state">UF</label>
                                <input class="form-control text-uppercase" id="state" name="state" type="text" value="<?= e(patientValue($editingPatient, 'state')); ?>" maxlength="2">
                            </div>
                        </div>

                        <div class="mt-3 mb-4">
                            <label class="form-label" for="status">Status</label>
                            <select class="form-select" id="status" name="status" required>
                                <?php foreach ($statuses as $status): ?>
                                    <option value="<?= e($status); ?>" <?= (patientValue($editingPatient, 'status') ?: 'ativo') === $status ? 'selected' : ''; ?>><?= e($status); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="d-grid gap-2">
                            <button class="btn btn-success" type="submit"><?= e($buttonText); ?></button>
                            <?php if ($isEditing): ?>
                                <a class="btn btn-outline-secondary" href="patients.php">Cancelar edição</a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
