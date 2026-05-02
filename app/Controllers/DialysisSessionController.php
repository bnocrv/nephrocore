<?php
/**
 * NephroCore - Controller do módulo de Sessões de Diálise.
 *
 * Aqui ficam as regras clínicas e de segurança do módulo. A view apenas
 * exibe dados; o backend sempre valida tudo novamente.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/Core/session.php';
require_once dirname(__DIR__) . '/Services/PrivacyService.php';

class DialysisSessionController
{
    private const PER_PAGE = 10;

    private array $shifts = ['manha' => 'Manhã', 'tarde' => 'Tarde', 'noite' => 'Noite'];
    private array $statuses = ['agendada' => 'Agendada', 'em_andamento' => 'Em andamento', 'concluida' => 'Concluída', 'cancelada' => 'Cancelada'];
    private array $accessTypes = ['fistula' => 'Fístula', 'cateter' => 'Cateter', 'enxerto' => 'Enxerto', 'outro' => 'Outro'];

    private PDO $pdo;
    private PrivacyService $privacy;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->privacy = new PrivacyService($pdo);
        startSecureSession();
    }

    public function handle(): array
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->handlePost();
        }

        return $this->getPageData();
    }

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
                'create' => $this->createSession(),
                'update' => $this->updateSession(),
                'change_status' => $this->changeStatus(),
                default => $this->setFlash('danger', 'Ação inválida.'),
            };
        } catch (InvalidArgumentException $exception) {
            $this->setFlash('danger', $exception->getMessage());
        } catch (Throwable $exception) {
            $this->logError('Erro em sessão de diálise: ' . $exception->getMessage());
            $this->setFlash('danger', 'Não foi possível concluir a operação.');
        }

        $this->redirect();
    }

    private function getPageData(): array
    {
        $filters = [
            'search' => trim((string) ($_GET['search'] ?? '')),
            'date' => trim((string) ($_GET['date'] ?? '')),
            'shift' => (string) ($_GET['shift'] ?? ''),
            'status' => (string) ($_GET['status'] ?? ''),
        ];

        if ($filters['shift'] !== '' && !array_key_exists($filters['shift'], $this->shifts)) {
            $filters['shift'] = '';
        }
        if ($filters['status'] !== '' && !array_key_exists($filters['status'], $this->statuses)) {
            $filters['status'] = '';
        }

        [$whereSql, $params] = $this->buildFilters($filters);
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $offset = ($page - 1) * self::PER_PAGE;

        $count = $this->pdo->prepare("SELECT COUNT(*) FROM dialysis_sessions ds INNER JOIN patients p ON p.id = ds.patient_id {$whereSql}");
        foreach ($params as $key => $value) {
            $count->bindValue(':' . $key, $value, PDO::PARAM_STR);
        }
        $count->execute();
        $total = (int) $count->fetchColumn();
        $totalPages = max(1, (int) ceil($total / self::PER_PAGE));
        if ($page > $totalPages) {
            $page = $totalPages;
            $offset = ($page - 1) * self::PER_PAGE;
        }

        $list = $this->pdo->prepare(
            "SELECT ds.*, p.full_name AS patient_name
             FROM dialysis_sessions ds
             INNER JOIN patients p ON p.id = ds.patient_id
             {$whereSql}
             ORDER BY ds.session_date DESC, ds.id DESC
             LIMIT :limit OFFSET :offset"
        );
        foreach ($params as $key => $value) {
            $list->bindValue(':' . $key, $value, PDO::PARAM_STR);
        }
        $list->bindValue(':limit', self::PER_PAGE, PDO::PARAM_INT);
        $list->bindValue(':offset', $offset, PDO::PARAM_INT);
        $list->execute();

        $editingSession = null;
        $viewingSession = null;
        $screenAction = (string) ($_GET['action'] ?? '');
        $id = (int) ($_GET['id'] ?? 0);

        if ($screenAction === 'edit' && $id > 0) {
            $editingSession = $this->findSessionById($id);
        }
        if ($screenAction === 'view' && $id > 0) {
            $viewingSession = $this->findSessionById($id);
            if ($viewingSession) {
                $this->privacy->logPatientAccess((int) $viewingSession['patient_id'], 'dialysis_session_viewed', 'dialysis-sessions.php');
            }
        }

        return [
            'sessions' => $list->fetchAll(),
            'patients' => $this->listPatients(),
            'editingSession' => $editingSession,
            'viewingSession' => $viewingSession,
            'shifts' => $this->shifts,
            'statuses' => $this->statuses,
            'accessTypes' => $this->accessTypes,
            'filters' => $filters,
            'page' => $page,
            'totalPages' => $totalPages,
            'total' => $total,
            'csrfToken' => $this->getCsrfToken(),
            'flash' => $this->consumeFlash(),
        ];
    }

    private function buildFilters(array $filters): array
    {
        $where = [];
        $params = [];

        if ($filters['search'] !== '') {
            $where[] = 'p.full_name LIKE :search';
            $params['search'] = '%' . $filters['search'] . '%';
        }
        if ($filters['date'] !== '') {
            $where[] = 'ds.session_date = :session_date';
            $params['session_date'] = $filters['date'];
        }
        if ($filters['shift'] !== '') {
            $where[] = 'ds.shift = :shift';
            $params['shift'] = $filters['shift'];
        }
        if ($filters['status'] !== '') {
            $where[] = 'ds.status = :status';
            $params['status'] = $filters['status'];
        }

        return [empty($where) ? '' : 'WHERE ' . implode(' AND ', $where), $params];
    }

    private function createSession(): void
    {
        $data = $this->validatedSessionData();
        $data['status'] = $data['status'] ?: 'agendada';
        $this->applyStatusRules($data, null);

        $columns = array_keys($data);
        $sql = 'INSERT INTO dialysis_sessions (' . implode(', ', $columns) . ', created_by, created_at) VALUES (:' . implode(', :', $columns) . ', :created_by, NOW())';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($data + ['created_by' => $_SESSION['user_id'] ?? null]);

        $id = (int) $this->pdo->lastInsertId();
        $this->audit('dialysis_session_created', $id, null, $data);
        $this->setFlash('success', 'Sessão de diálise cadastrada com sucesso.');
    }

    private function updateSession(): void
    {
        $id = (int) ($_POST['id'] ?? 0);
        $old = $this->findSessionById($id);
        if (!$old) {
            $this->setFlash('danger', 'Sessão não encontrada.');
            return;
        }
        if ($old['status'] === 'cancelada' && ($_SESSION['user_role'] ?? '') !== 'admin') {
            $this->setFlash('danger', 'Sessões canceladas só podem ser editadas por admin.');
            return;
        }

        $data = $this->validatedSessionData();
        $this->applyStatusRules($data, $old);

        $sets = [];
        foreach (array_keys($data) as $column) {
            $sets[] = $column . ' = :' . $column;
        }
        $sql = 'UPDATE dialysis_sessions SET ' . implode(', ', $sets) . ', updated_by = :updated_by WHERE id = :id';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($data + ['updated_by' => $_SESSION['user_id'] ?? null, 'id' => $id]);

        $new = $this->findSessionById($id);
        $this->audit('dialysis_session_updated', $id, $old, $new);
        $this->setFlash('success', 'Sessão de diálise atualizada com sucesso.');
    }

    private function changeStatus(): void
    {
        $id = (int) ($_POST['id'] ?? 0);
        $status = (string) ($_POST['status'] ?? '');
        $old = $this->findSessionById($id);
        if (!$old || !array_key_exists($status, $this->statuses)) {
            $this->setFlash('danger', 'Alteração de status inválida.');
            return;
        }

        $data = $this->sessionDataFromExisting($old);
        $data['status'] = $status;
        $this->applyStatusRules($data, $old);

        $stmt = $this->pdo->prepare(
            'UPDATE dialysis_sessions SET status = :status, start_time = :start_time, end_time = :end_time, updated_by = :updated_by WHERE id = :id'
        );
        $stmt->execute([
            'status' => $data['status'],
            'start_time' => $data['start_time'],
            'end_time' => $data['end_time'],
            'updated_by' => $_SESSION['user_id'] ?? null,
            'id' => $id,
        ]);

        $this->audit('dialysis_session_status_changed', $id, ['status' => $old['status']], ['status' => $status]);
        $this->setFlash('success', 'Status da sessão atualizado com sucesso.');
    }

    private function applyStatusRules(array &$data, ?array $old): void
    {
        if ($data['status'] === 'em_andamento' && empty($data['start_time'])) {
            $data['start_time'] = date('H:i:s');
        }
        if ($data['status'] === 'concluida') {
            $required = ['pre_weight', 'post_weight', 'systolic_pressure_start', 'diastolic_pressure_start', 'systolic_pressure_end', 'diastolic_pressure_end'];
            foreach ($required as $field) {
                if ($data[$field] === null || $data[$field] === '') {
                    throw new InvalidArgumentException('Para concluir, informe peso pré, peso pós, pressão inicial e pressão final.');
                }
            }
            if (empty($data['end_time'])) {
                $data['end_time'] = date('H:i:s');
            }
        }
    }

    private function validatedSessionData(): array
    {
        $data = [
            'patient_id' => (int) ($_POST['patient_id'] ?? 0),
            'session_date' => $this->requiredString('session_date', 'Data obrigatória.'),
            'shift' => (string) ($_POST['shift'] ?? ''),
            'status' => (string) ($_POST['status'] ?? 'agendada'),
            'machine_number' => $this->nullableString('machine_number'),
            'chair_number' => $this->nullableString('chair_number'),
            'start_time' => $this->nullableString('start_time'),
            'end_time' => $this->nullableString('end_time'),
            'pre_weight' => $this->nullableDecimal('pre_weight', false),
            'post_weight' => $this->nullableDecimal('post_weight', false),
            'dry_weight' => $this->nullableDecimal('dry_weight', false),
            'systolic_pressure_start' => $this->nullableInt('systolic_pressure_start'),
            'diastolic_pressure_start' => $this->nullableInt('diastolic_pressure_start'),
            'systolic_pressure_end' => $this->nullableInt('systolic_pressure_end'),
            'diastolic_pressure_end' => $this->nullableInt('diastolic_pressure_end'),
            'heart_rate_start' => $this->nullableInt('heart_rate_start'),
            'heart_rate_end' => $this->nullableInt('heart_rate_end'),
            'temperature_start' => $this->nullableDecimal('temperature_start', true),
            'temperature_end' => $this->nullableDecimal('temperature_end', true),
            'ultrafiltration_goal' => $this->nullableDecimal('ultrafiltration_goal', false),
            'ultrafiltration_achieved' => $this->nullableDecimal('ultrafiltration_achieved', false),
            'heparin_dose' => $this->nullableString('heparin_dose'),
            'dialyzer' => $this->nullableString('dialyzer'),
            'access_type' => $this->nullableString('access_type'),
            'access_location' => $this->nullableString('access_location'),
            'complications' => $this->nullableString('complications'),
            'nursing_notes' => $this->nullableString('nursing_notes'),
            'medical_notes' => $this->nullableString('medical_notes'),
        ];

        if ($data['patient_id'] <= 0 || !$this->patientExists($data['patient_id'])) {
            throw new InvalidArgumentException('Paciente obrigatório.');
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $data['session_date'])) {
            throw new InvalidArgumentException('Data inválida.');
        }
        if (!array_key_exists($data['shift'], $this->shifts)) {
            throw new InvalidArgumentException('Turno obrigatório.');
        }
        if (!array_key_exists($data['status'], $this->statuses)) {
            throw new InvalidArgumentException('Status inválido.');
        }
        if ($data['access_type'] !== null && !array_key_exists($data['access_type'], $this->accessTypes)) {
            throw new InvalidArgumentException('Tipo de acesso inválido.');
        }

        return $data;
    }

    private function sessionDataFromExisting(array $old): array
    {
        $keys = ['patient_id','session_date','shift','status','machine_number','chair_number','start_time','end_time','pre_weight','post_weight','dry_weight','systolic_pressure_start','diastolic_pressure_start','systolic_pressure_end','diastolic_pressure_end','heart_rate_start','heart_rate_end','temperature_start','temperature_end','ultrafiltration_goal','ultrafiltration_achieved','heparin_dose','dialyzer','access_type','access_location','complications','nursing_notes','medical_notes'];
        $data = [];
        foreach ($keys as $key) {
            $data[$key] = $old[$key] ?? null;
        }
        return $data;
    }

    private function listPatients(): array
    {
        $stmt = $this->pdo->prepare('SELECT id, full_name, cpf, status FROM patients ORDER BY full_name ASC LIMIT 500');
        $stmt->execute();
        return $stmt->fetchAll();
    }

    private function patientExists(int $patientId): bool
    {
        $stmt = $this->pdo->prepare('SELECT id FROM patients WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $patientId]);
        return (bool) $stmt->fetch();
    }

    private function findSessionById(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }
        $stmt = $this->pdo->prepare(
            'SELECT ds.*, p.full_name AS patient_name, creator.name AS created_by_name, updater.name AS updated_by_name
             FROM dialysis_sessions ds
             INNER JOIN patients p ON p.id = ds.patient_id
             LEFT JOIN users creator ON creator.id = ds.created_by
             LEFT JOIN users updater ON updater.id = ds.updated_by
             WHERE ds.id = :id LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $session = $stmt->fetch();
        return $session ?: null;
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

    private function nullableDecimal(string $field, bool $allowNegative): ?string
    {
        $value = str_replace(',', '.', trim((string) ($_POST[$field] ?? '')));
        if ($value === '') {
            return null;
        }
        if (!is_numeric($value)) {
            throw new InvalidArgumentException('Campo decimal inválido: ' . $field);
        }
        if (!$allowNegative && (float) $value < 0) {
            throw new InvalidArgumentException('Pesos e volumes não podem ser negativos.');
        }
        return number_format((float) $value, $field === 'temperature_start' || $field === 'temperature_end' ? 1 : 2, '.', '');
    }

    private function nullableInt(string $field): ?int
    {
        $value = trim((string) ($_POST[$field] ?? ''));
        if ($value === '') {
            return null;
        }
        if (!filter_var($value, FILTER_VALIDATE_INT) && $value !== '0') {
            throw new InvalidArgumentException('Pressão arterial e frequência cardíaca devem ser números inteiros.');
        }
        return (int) $value;
    }

    private function audit(string $action, int $recordId, ?array $oldData, ?array $newData): void
    {
        try {
            $stmt = $this->pdo->prepare(
                'INSERT INTO audit_logs (user_id, action, table_name, record_id, old_data, new_data, ip_address, user_agent, created_at)
                 VALUES (:user_id, :action, :table_name, :record_id, :old_data, :new_data, :ip_address, :user_agent, NOW())'
            );
            $stmt->execute([
                'user_id' => $_SESSION['user_id'] ?? null,
                'action' => $action,
                'table_name' => 'dialysis_sessions',
                'record_id' => $recordId,
                'old_data' => $oldData === null ? null : json_encode($oldData, JSON_UNESCAPED_UNICODE),
                'new_data' => $newData === null ? null : json_encode($newData, JSON_UNESCAPED_UNICODE),
                'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
                'user_agent' => substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
            ]);
        } catch (Throwable $exception) {
            $this->logError('Erro ao registrar auditoria de sessão: ' . $exception->getMessage());
        }
    }

    private function getCsrfToken(): string
    {
        if (empty($_SESSION['dialysis_sessions_csrf_token'])) {
            $_SESSION['dialysis_sessions_csrf_token'] = bin2hex(random_bytes(32));
        }
        return (string) $_SESSION['dialysis_sessions_csrf_token'];
    }

    private function isValidCsrfToken(string $token): bool
    {
        return !empty($_SESSION['dialysis_sessions_csrf_token']) && hash_equals((string) $_SESSION['dialysis_sessions_csrf_token'], $token);
    }

    private function setFlash(string $type, string $message): void
    {
        $_SESSION['dialysis_sessions_flash'] = ['type' => $type, 'message' => $message];
    }

    private function consumeFlash(): ?array
    {
        $flash = $_SESSION['dialysis_sessions_flash'] ?? null;
        unset($_SESSION['dialysis_sessions_flash']);
        return is_array($flash) ? $flash : null;
    }

    private function redirect(): void
    {
        header('Location: dialysis-sessions.php');
        exit;
    }

    private function logError(string $message): void
    {
        error_log('[' . date('Y-m-d H:i:s') . '] ' . $message . PHP_EOL, 3, dirname(__DIR__, 2) . '/logs/database.log');
    }
}
