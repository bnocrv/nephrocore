<?php
/**
 * NephroCore - Controller do modulo de pacientes.
 *
 * Este arquivo concentra as regras de cadastro, edicao, detalhes, status,
 * busca, paginacao e auditoria dos pacientes.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/Core/session.php';
require_once dirname(__DIR__) . '/Services/PrivacyService.php';

class PatientController
{
    private const PER_PAGE = 10;

    /** @var string[] */
    private array $allowedGenders = ['masculino', 'feminino', 'outro'];

    /** @var string[] */
    private array $allowedStatuses = ['ativo', 'inativo', 'obito', 'transferido'];

    private PDO $pdo;
    private PrivacyService $privacy;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->privacy = new PrivacyService($pdo);
        startSecureSession();
    }

    /**
     * Entrada principal do modulo.
     */
    public function handle(): array
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->handlePost();
        }

        return $this->getPageData();
    }

    /**
     * Processa formularios enviados pela tela.
     */
    private function handlePost(): void
    {
        $action = (string) ($_POST['action'] ?? '');
        $csrfToken = (string) ($_POST['csrf_token'] ?? '');

        if (!$this->isValidCsrfToken($csrfToken)) {
            $this->setFlash('danger', 'Sessão expirada. Tente novamente.');
            $this->redirect();
        }

        try {
            match ($action) {
                'create' => $this->createPatient(),
                'update' => $this->updatePatient(),
                'change_status' => $this->changeStatus(),
                'accept_consent' => $this->acceptConsent(),
                'revoke_consent' => $this->revokeConsent(),
                default => $this->setFlash('danger', 'Ação inválida.'),
            };
        } catch (InvalidArgumentException $exception) {
            $this->setFlash('danger', $exception->getMessage());
        } catch (Throwable $exception) {
            $this->logError('Erro no modulo de pacientes: ' . $exception->getMessage());
            $this->setFlash('danger', 'Não foi possível concluir a operação.');
        }

        $this->redirect();
    }

    /**
     * Monta os dados que a view precisa para renderizar a tela.
     */
    private function getPageData(): array
    {
        $search = trim((string) ($_GET['search'] ?? ''));
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $offset = ($page - 1) * self::PER_PAGE;

        $whereSql = '';
        $params = [];

        if ($search !== '') {
            $whereSql = 'WHERE full_name LIKE :search OR cpf LIKE :search OR cns LIKE :search';
            $params['search'] = '%' . $search . '%';
        }

        $countStatement = $this->pdo->prepare("SELECT COUNT(*) FROM patients {$whereSql}");
        foreach ($params as $key => $value) {
            $countStatement->bindValue(':' . $key, $value, PDO::PARAM_STR);
        }
        $countStatement->execute();

        $total = (int) $countStatement->fetchColumn();
        $totalPages = max(1, (int) ceil($total / self::PER_PAGE));

        if ($page > $totalPages) {
            $page = $totalPages;
            $offset = ($page - 1) * self::PER_PAGE;
        }

        $listStatement = $this->pdo->prepare(
            "SELECT id, full_name, cpf, cns, birth_date, gender, phone, email, city, state, status, created_at
             FROM patients
             {$whereSql}
             ORDER BY full_name ASC
             LIMIT :limit OFFSET :offset"
        );

        foreach ($params as $key => $value) {
            $listStatement->bindValue(':' . $key, $value, PDO::PARAM_STR);
        }
        $listStatement->bindValue(':limit', self::PER_PAGE, PDO::PARAM_INT);
        $listStatement->bindValue(':offset', $offset, PDO::PARAM_INT);
        $listStatement->execute();

        $editingPatient = null;
        $viewingPatient = null;
        $screenAction = (string) ($_GET['action'] ?? '');
        $id = (int) ($_GET['id'] ?? 0);

        if ($screenAction === 'edit' && $id > 0) {
            $editingPatient = $this->findPatientById($id);
        }

        if ($screenAction === 'view' && $id > 0) {
            $viewingPatient = $this->findPatientById($id);
            if ($viewingPatient) {
                $this->privacy->logPatientAccess($id, 'patient_details_viewed', 'patients.php');
            }
        }

        return [
            'patients' => $listStatement->fetchAll(),
            'editingPatient' => $editingPatient,
            'viewingPatient' => $viewingPatient,
            'activeConsentTerms' => $viewingPatient ? $this->privacy->activeTerms() : [],
            'patientConsents' => $viewingPatient ? $this->privacy->patientConsents((int) $viewingPatient['id']) : [],
            'genders' => $this->allowedGenders,
            'statuses' => $this->allowedStatuses,
            'search' => $search,
            'page' => $page,
            'totalPages' => $totalPages,
            'total' => $total,
            'csrfToken' => $this->getCsrfToken(),
            'flash' => $this->consumeFlash(),
        ];
    }

    /**
     * Cadastra paciente.
     */
    private function createPatient(): void
    {
        $data = $this->validatedPatientData();

        if ($this->cpfExists($data['cpf'])) {
            $this->setFlash('danger', 'Este CPF já está em uso.');
            return;
        }

        if ($this->cnsExists($data['cns'])) {
            $this->setFlash('danger', 'Este CNS já está em uso.');
            return;
        }

        $statement = $this->pdo->prepare(
            'INSERT INTO patients (
                full_name, cpf, cns, birth_date, gender, phone, email, mother_name,
                emergency_contact_name, emergency_contact_phone, zip_code, address,
                number, complement, neighborhood, city, state, status, created_by, created_at
             ) VALUES (
                :full_name, :cpf, :cns, :birth_date, :gender, :phone, :email, :mother_name,
                :emergency_contact_name, :emergency_contact_phone, :zip_code, :address,
                :number, :complement, :neighborhood, :city, :state, :status, :created_by, NOW()
             )'
        );

        $statement->execute($data + ['created_by' => $_SESSION['user_id'] ?? null]);

        $patientId = (int) $this->pdo->lastInsertId();
        $this->audit('patient_created', $patientId, null, $data);
        $this->setFlash('success', 'Paciente cadastrado com sucesso.');
    }

    /**
     * Edita paciente existente.
     */
    private function updatePatient(): void
    {
        $patientId = (int) ($_POST['id'] ?? 0);
        $oldPatient = $this->findPatientById($patientId);

        if (!$oldPatient) {
            $this->setFlash('danger', 'Paciente não encontrado.');
            return;
        }

        $data = $this->validatedPatientData();

        if ($this->cpfExists($data['cpf'], $patientId)) {
            $this->setFlash('danger', 'Este CPF já está em uso.');
            return;
        }

        if ($this->cnsExists($data['cns'], $patientId)) {
            $this->setFlash('danger', 'Este CNS já está em uso.');
            return;
        }

        $statement = $this->pdo->prepare(
            'UPDATE patients
             SET full_name = :full_name,
                 cpf = :cpf,
                 cns = :cns,
                 birth_date = :birth_date,
                 gender = :gender,
                 phone = :phone,
                 email = :email,
                 mother_name = :mother_name,
                 emergency_contact_name = :emergency_contact_name,
                 emergency_contact_phone = :emergency_contact_phone,
                 zip_code = :zip_code,
                 address = :address,
                 number = :number,
                 complement = :complement,
                 neighborhood = :neighborhood,
                 city = :city,
                 state = :state,
                 status = :status,
                 updated_by = :updated_by
             WHERE id = :id'
        );

        $statement->execute($data + [
            'updated_by' => $_SESSION['user_id'] ?? null,
            'id' => $patientId,
        ]);

        $newPatient = $this->findPatientById($patientId);
        $this->audit('patient_updated', $patientId, $oldPatient, $newPatient);
        $this->setFlash('success', 'Paciente atualizado com sucesso.');
    }

    /**
     * Altera apenas o status do paciente.
     */
    private function changeStatus(): void
    {
        $patientId = (int) ($_POST['id'] ?? 0);
        $newStatus = (string) ($_POST['status'] ?? '');
        $oldPatient = $this->findPatientById($patientId);

        if (!$oldPatient || !in_array($newStatus, $this->allowedStatuses, true)) {
            $this->setFlash('danger', 'Alteração de status inválida.');
            return;
        }

        $statement = $this->pdo->prepare('UPDATE patients SET status = :status, updated_by = :updated_by WHERE id = :id');
        $statement->execute([
            'status' => $newStatus,
            'updated_by' => $_SESSION['user_id'] ?? null,
            'id' => $patientId,
        ]);

        $this->audit('patient_status_changed', $patientId, ['status' => $oldPatient['status']], ['status' => $newStatus]);
        $this->setFlash('success', 'Status do paciente atualizado com sucesso.');
    }

    private function acceptConsent(): void
    {
        $patientId = (int) ($_POST['patient_id'] ?? 0);
        if (!$this->findPatientById($patientId)) {
            throw new InvalidArgumentException('Paciente não encontrado.');
        }

        $this->privacy->acceptConsent($patientId, (int) ($_POST['consent_term_id'] ?? 0), (int) ($_SESSION['user_id'] ?? 0));
        $this->setFlash('success', 'Consentimento registrado com sucesso.');
        $this->redirect('patients.php?action=view&id=' . $patientId);
    }

    private function revokeConsent(): void
    {
        $patientId = (int) ($_POST['patient_id'] ?? 0);
        if (!$this->findPatientById($patientId)) {
            throw new InvalidArgumentException('Paciente não encontrado.');
        }

        $this->privacy->revokeConsent((int) ($_POST['consent_id'] ?? 0), (int) ($_SESSION['user_id'] ?? 0));
        $this->setFlash('success', 'Consentimento revogado com sucesso.');
        $this->redirect('patients.php?action=view&id=' . $patientId);
    }

    /**
     * Valida e normaliza os dados enviados pelo formulario.
     */
    private function validatedPatientData(): array
    {
        $data = [
            'full_name' => $this->requiredString('full_name', 'Nome obrigatório.'),
            'cpf' => $this->nullableString('cpf'),
            'cns' => $this->nullableString('cns'),
            'birth_date' => $this->requiredString('birth_date', 'Data de nascimento obrigatória.'),
            'gender' => (string) ($_POST['gender'] ?? ''),
            'phone' => $this->nullableString('phone'),
            'email' => $this->nullableString('email'),
            'mother_name' => $this->nullableString('mother_name'),
            'emergency_contact_name' => $this->nullableString('emergency_contact_name'),
            'emergency_contact_phone' => $this->nullableString('emergency_contact_phone'),
            'zip_code' => $this->nullableString('zip_code'),
            'address' => $this->nullableString('address'),
            'number' => $this->nullableString('number'),
            'complement' => $this->nullableString('complement'),
            'neighborhood' => $this->nullableString('neighborhood'),
            'city' => $this->nullableString('city'),
            'state' => strtoupper((string) $this->nullableString('state')),
            'status' => (string) ($_POST['status'] ?? 'ativo'),
        ];

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $data['birth_date'])) {
            throw new InvalidArgumentException('Data de nascimento inválida.');
        }

        if (!in_array($data['gender'], $this->allowedGenders, true)) {
            throw new InvalidArgumentException('Sexo inválido.');
        }

        if ($data['email'] !== null && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Email inválido.');
        }

        if (!in_array($data['status'], $this->allowedStatuses, true)) {
            throw new InvalidArgumentException('Status inválido.');
        }

        if ($data['state'] === '') {
            $data['state'] = null;
        }

        return $data;
    }

    private function requiredString(string $field, string $message): string
    {
        $value = trim((string) ($_POST[$field] ?? ''));

        if ($value === '') {
            throw new InvalidArgumentException($message);
        }

        return $value;
    }

    private function nullableString(string $field): ?string
    {
        $value = trim((string) ($_POST[$field] ?? ''));
        return $value === '' ? null : $value;
    }

    private function findPatientById(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }

        $statement = $this->pdo->prepare(
            'SELECT p.*, creator.name AS created_by_name, updater.name AS updated_by_name
             FROM patients p
             LEFT JOIN users creator ON creator.id = p.created_by
             LEFT JOIN users updater ON updater.id = p.updated_by
             WHERE p.id = :id
             LIMIT 1'
        );
        $statement->execute(['id' => $id]);
        $patient = $statement->fetch();

        return $patient ?: null;
    }

    private function cpfExists(?string $cpf, ?int $ignorePatientId = null): bool
    {
        return $this->uniqueValueExists('cpf', $cpf, $ignorePatientId);
    }

    private function cnsExists(?string $cns, ?int $ignorePatientId = null): bool
    {
        return $this->uniqueValueExists('cns', $cns, $ignorePatientId);
    }

    private function uniqueValueExists(string $column, ?string $value, ?int $ignorePatientId = null): bool
    {
        if ($value === null) {
            return false;
        }

        $sql = "SELECT id FROM patients WHERE {$column} = :value";
        $params = ['value' => $value];

        if ($ignorePatientId !== null) {
            $sql .= ' AND id <> :id';
            $params['id'] = $ignorePatientId;
        }

        $sql .= ' LIMIT 1';
        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);

        return (bool) $statement->fetch();
    }

    /**
     * Registra auditoria da acao realizada no paciente.
     */
    private function audit(string $action, int $recordId, ?array $oldData, ?array $newData): void
    {
        try {
            $statement = $this->pdo->prepare(
                'INSERT INTO audit_logs (user_id, action, table_name, record_id, old_data, new_data, ip_address, user_agent, created_at)
                 VALUES (:user_id, :action, :table_name, :record_id, :old_data, :new_data, :ip_address, :user_agent, NOW())'
            );

            $statement->execute([
                'user_id' => $_SESSION['user_id'] ?? null,
                'action' => $action,
                'table_name' => 'patients',
                'record_id' => $recordId,
                'old_data' => $oldData === null ? null : json_encode($oldData, JSON_UNESCAPED_UNICODE),
                'new_data' => $newData === null ? null : json_encode($newData, JSON_UNESCAPED_UNICODE),
                'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
                'user_agent' => substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
            ]);
        } catch (Throwable $exception) {
            $this->logError('Erro ao registrar auditoria de pacientes: ' . $exception->getMessage());
        }
    }

    private function getCsrfToken(): string
    {
        if (empty($_SESSION['patients_csrf_token'])) {
            $_SESSION['patients_csrf_token'] = bin2hex(random_bytes(32));
        }

        return (string) $_SESSION['patients_csrf_token'];
    }

    private function isValidCsrfToken(string $token): bool
    {
        return !empty($_SESSION['patients_csrf_token']) && hash_equals((string) $_SESSION['patients_csrf_token'], $token);
    }

    private function setFlash(string $type, string $message): void
    {
        $_SESSION['patients_flash'] = ['type' => $type, 'message' => $message];
    }

    private function consumeFlash(): ?array
    {
        $flash = $_SESSION['patients_flash'] ?? null;
        unset($_SESSION['patients_flash']);

        return is_array($flash) ? $flash : null;
    }

    private function redirect(string $url = 'patients.php'): void
    {
        header('Location: ' . $url);
        exit;
    }

    private function logError(string $message): void
    {
        $logMessage = '[' . date('Y-m-d H:i:s') . '] ' . $message . PHP_EOL;
        error_log($logMessage, 3, dirname(__DIR__, 2) . '/logs/database.log');
    }
}
