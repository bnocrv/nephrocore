<?php
/**
 * NephroCore - Controller do Prontuário Eletrônico.
 *
 * O prontuário é imutável: depois de criado, um registro não pode ser
 * editado nem excluido. Isso preserva o historico assistencial.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/Core/session.php';
require_once dirname(__DIR__) . '/Services/PrivacyService.php';

class MedicalRecordController
{
    /** @var array<string, string> */
    private array $recordTypes = [
        'evolucao_medica' => 'Evolução médica',
        'evolucao_enfermagem' => 'Evolução de enfermagem',
        'observacao' => 'Observação',
        'prescricao' => 'Prescrição',
    ];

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
     * Processa a criação de novo registro no prontuário.
     */
    private function handlePost(): void
    {
        $csrfToken = (string) ($_POST['csrf_token'] ?? '');

        if (!$this->isValidCsrfToken($csrfToken)) {
            $this->setFlash('danger', 'Sessão expirada. Tente novamente.');
            $this->redirect();
        }

        try {
            $this->createRecord();
        } catch (InvalidArgumentException $exception) {
            $this->setFlash('danger', $exception->getMessage());
        } catch (Throwable $exception) {
            $this->logError('Erro no módulo de prontuário: ' . $exception->getMessage());
            $this->setFlash('danger', 'Não foi possível salvar o registro do prontuário.');
        }

        $patientId = (int) ($_POST['patient_id'] ?? 0);
        $type = (string) ($_POST['filter_type'] ?? '');
        $query = ['patient_id' => $patientId];

        if ($type !== '') {
            $query['type'] = $type;
        }

        $this->redirect('medical-records.php?' . http_build_query($query));
    }

    /**
     * Prepara pacientes, filtros e registros para a view.
     */
    private function getPageData(): array
    {
        $patientId = (int) ($_GET['patient_id'] ?? 0);
        $filterType = (string) ($_GET['type'] ?? '');

        if ($filterType !== '' && !array_key_exists($filterType, $this->recordTypes)) {
            $filterType = '';
        }

        $selectedPatient = $patientId > 0 ? $this->findPatientById($patientId) : null;
        $records = $selectedPatient ? $this->getRecords($patientId, $filterType) : [];
        if ($selectedPatient) {
            $this->privacy->logPatientAccess($patientId, 'medical_record_viewed', 'medical-records.php');
        }

        return [
            'patients' => $this->listPatientsForSelect(),
            'selectedPatient' => $selectedPatient,
            'records' => $records,
            'recordTypes' => $this->recordTypes,
            'filterType' => $filterType,
            'csrfToken' => $this->getCsrfToken(),
            'flash' => $this->consumeFlash(),
        ];
    }

    /**
     * Cria um novo registro imutável no prontuário.
     */
    private function createRecord(): void
    {
        $patientId = (int) ($_POST['patient_id'] ?? 0);
        $recordType = (string) ($_POST['record_type'] ?? '');
        $description = trim((string) ($_POST['description'] ?? ''));
        $createdBy = (int) ($_SESSION['user_id'] ?? 0);

        if (!$this->findPatientById($patientId)) {
            throw new InvalidArgumentException('Selecione um paciente válido.');
        }

        if (!array_key_exists($recordType, $this->recordTypes)) {
            throw new InvalidArgumentException('Tipo de registro inválido.');
        }

        if ($description === '') {
            throw new InvalidArgumentException('A descrição do registro é obrigatória.');
        }

        if ($createdBy <= 0) {
            throw new InvalidArgumentException('Usuário autenticado inválido.');
        }

        $statement = $this->pdo->prepare(
            'INSERT INTO medical_records (patient_id, record_type, description, created_by, created_at)
             VALUES (:patient_id, :record_type, :description, :created_by, NOW())'
        );

        $statement->execute([
            'patient_id' => $patientId,
            'record_type' => $recordType,
            'description' => $description,
            'created_by' => $createdBy,
        ]);

        $recordId = (int) $this->pdo->lastInsertId();
        $this->audit('medical_record_created', $recordId, null, [
            'patient_id' => $patientId,
            'record_type' => $recordType,
            'description' => $description,
            'created_by' => $createdBy,
        ]);

        $this->setFlash('success', 'Registro de prontuário criado com sucesso.');
    }

    /**
     * Lista pacientes ativos ou não para seleção do prontuário.
     */
    private function listPatientsForSelect(): array
    {
        $statement = $this->pdo->prepare(
            'SELECT id, full_name, cpf, cns, status
             FROM patients
             ORDER BY full_name ASC
             LIMIT 500'
        );
        $statement->execute();

        return $statement->fetchAll();
    }

    private function findPatientById(int $patientId): ?array
    {
        if ($patientId <= 0) {
            return null;
        }

        $statement = $this->pdo->prepare(
            'SELECT id, full_name, cpf, cns, birth_date, gender, status
             FROM patients
             WHERE id = :id
             LIMIT 1'
        );
        $statement->execute(['id' => $patientId]);
        $patient = $statement->fetch();

        return $patient ?: null;
    }

    /**
     * Lista historico completo em ordem decrescente de data.
     */
    private function getRecords(int $patientId, string $filterType): array
    {
        $whereType = '';
        $params = ['patient_id' => $patientId];

        if ($filterType !== '') {
            $whereType = 'AND mr.record_type = :record_type';
            $params['record_type'] = $filterType;
        }

        $statement = $this->pdo->prepare(
            "SELECT mr.id, mr.record_type, mr.description, mr.created_at, u.name AS professional_name, u.role AS professional_role
             FROM medical_records mr
             INNER JOIN users u ON u.id = mr.created_by
             WHERE mr.patient_id = :patient_id {$whereType}
             ORDER BY mr.created_at DESC, mr.id DESC"
        );
        $statement->execute($params);

        return $statement->fetchAll();
    }

    /**
     * Auditoria da criacao do registro.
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
                'table_name' => 'medical_records',
                'record_id' => $recordId,
                'old_data' => $oldData === null ? null : json_encode($oldData, JSON_UNESCAPED_UNICODE),
                'new_data' => $newData === null ? null : json_encode($newData, JSON_UNESCAPED_UNICODE),
                'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
                'user_agent' => substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
            ]);
        } catch (Throwable $exception) {
            $this->logError('Erro ao registrar auditoria de prontuário: ' . $exception->getMessage());
        }
    }

    private function getCsrfToken(): string
    {
        if (empty($_SESSION['medical_records_csrf_token'])) {
            $_SESSION['medical_records_csrf_token'] = bin2hex(random_bytes(32));
        }

        return (string) $_SESSION['medical_records_csrf_token'];
    }

    private function isValidCsrfToken(string $token): bool
    {
        return !empty($_SESSION['medical_records_csrf_token']) && hash_equals((string) $_SESSION['medical_records_csrf_token'], $token);
    }

    private function setFlash(string $type, string $message): void
    {
        $_SESSION['medical_records_flash'] = ['type' => $type, 'message' => $message];
    }

    private function consumeFlash(): ?array
    {
        $flash = $_SESSION['medical_records_flash'] ?? null;
        unset($_SESSION['medical_records_flash']);

        return is_array($flash) ? $flash : null;
    }

    private function redirect(string $url = 'medical-records.php'): void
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
