<?php
/**
 * NephroCore - Controller da API REST.
 *
 * Mantem os endpoints somente leitura para dados clinicos e permite escrita
 * apenas em notificações, conforme estratégia inicial de segurança.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/Services/ApiAuthService.php';
require_once dirname(__DIR__) . '/Services/NotificationService.php';
require_once dirname(__DIR__) . '/Core/helpers.php';
require_once dirname(__DIR__) . '/Core/session.php';

class ApiController
{
    private PDO $pdo;
    private ApiAuthService $auth;

    public function __construct(PDO $pdo, string $basePath)
    {
        $this->pdo = $pdo;
        $this->auth = new ApiAuthService($pdo, $basePath);
    }

    public function login(): void
    {
        $this->auth->assertRateLimit('api_login', 10, 60);
        $input = $this->jsonInput();
        $email = (string) ($input['email'] ?? '');
        $password = (string) ($input['password'] ?? '');
        if ($email === '' || $password === '') {
            $this->error('Requisicao invalida.', 400);
        }

        try {
            $result = $this->auth->login($email, $password, (string) ($input['name'] ?? 'Login API'), ['*'], $this->validDate($input['expires_at'] ?? null));
            $this->success($result, 201);
        } catch (InvalidArgumentException) {
            $this->error('Credenciais invalidas.', 401);
        }
    }

    public function me(): void
    {
        $auth = $this->authenticated();
        $this->success(['user' => $auth['user']]);
    }

    public function patients(): void
    {
        $auth = $this->authenticated();
        $this->requireRole($auth, ['admin', 'medico', 'enfermeiro', 'recepcao', 'financeiro']);
        $id = (int) ($_GET['id'] ?? 0);
        if ($id > 0) {
            $this->patientShow($auth, $id);
        }

        $stmt = $this->pdo->prepare('SELECT id, full_name, cpf, cns, birth_date, gender, phone, email, city, state, status FROM patients ORDER BY full_name ASC LIMIT 200');
        $stmt->execute();
        $rows = array_map(fn(array $p): array => $this->patientPayload($p, (string) $auth['user']['role'], false), $stmt->fetchAll());
        $this->success(['patients' => $rows]);
    }

    public function dialysisSessions(): void
    {
        $auth = $this->authenticated();
        $this->requireRole($auth, ['admin', 'medico', 'enfermeiro']);
        $id = (int) ($_GET['id'] ?? 0);
        $where = $id > 0 ? 'WHERE ds.id = :id' : '';
        $sql = "SELECT ds.*, p.full_name AS patient_name FROM dialysis_sessions ds INNER JOIN patients p ON p.id = ds.patient_id {$where} ORDER BY ds.session_date DESC, ds.id DESC LIMIT 200";
        $stmt = $this->pdo->prepare($sql);
        if ($id > 0) {
            $stmt->execute(['id' => $id]);
            $row = $stmt->fetch();
            if (!$row) $this->error('Não encontrado.', 404);
            $this->success(['session' => $row]);
        }
        $stmt->execute();
        $this->success(['sessions' => $stmt->fetchAll()]);
    }

    public function medicalRecords(): void
    {
        $auth = $this->authenticated();
        $this->requireRole($auth, ['admin', 'medico', 'enfermeiro']);
        $patientId = (int) ($_GET['patient_id'] ?? 0);
        if ($patientId <= 0) {
            $this->error('Informe patient_id.', 400);
        }
        $stmt = $this->pdo->prepare('SELECT mr.id, mr.patient_id, mr.record_type, mr.description, mr.created_at, u.name AS professional_name, u.role AS professional_role FROM medical_records mr INNER JOIN users u ON u.id = mr.created_by WHERE mr.patient_id = :patient_id ORDER BY mr.created_at DESC, mr.id DESC LIMIT 200');
        $stmt->execute(['patient_id' => $patientId]);
        $this->success(['records' => $stmt->fetchAll()]);
    }

    public function notifications(): void
    {
        $auth = $this->authenticated();
        $service = new NotificationService($this->pdo);
        $user = $auth['user'];

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $input = $this->jsonInput();
            $id = (int) ($input['id'] ?? 0);
            if ($id <= 0) {
                $this->error('Requisicao invalida.', 400);
            }
            $ok = $service->markAsRead($id, (int) $user['id'], (string) $user['role']);
            if (!$ok) {
                $this->error('Não encontrado.', 404);
            }
            $this->success(['read' => true]);
        }

        $this->success([
            'unread_count' => $service->getUnreadCount((int) $user['id'], (string) $user['role']),
            'notifications' => $service->getUserNotifications((int) $user['id'], (string) $user['role'], 100),
        ]);
    }

    public function adminTokens(): array
    {
        startSecureSession();
        $plainToken = $_SESSION['api_plain_token'] ?? null;
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $this->handleTokenPost();
        }
        $filters = [
            'user_id' => max(0, (int) ($_GET['user_id'] ?? 0)),
            'status' => in_array(($_GET['status'] ?? ''), ['ativo', 'revogado'], true) ? (string) $_GET['status'] : '',
        ];
        return [
            'tokens' => $this->auth->listTokens($filters),
            'users' => $this->users(),
            'filters' => $filters,
            'csrfToken' => $this->csrf(),
            'flash' => $this->consumeFlash(),
            'plainToken' => $plainToken,
        ];
    }

    private function handleTokenPost(): void
    {
        if (!$this->validCsrf((string) ($_POST['csrf_token'] ?? ''))) {
            $this->flash('danger', 'Sessão expirada.');
            $this->redirectTokens();
        }
        try {
            match ((string) ($_POST['action'] ?? '')) {
                'create' => $this->adminCreateToken(),
                'revoke' => $this->adminRevokeToken(),
                default => $this->flash('danger', 'Ação inválida.'),
            };
        } catch (Throwable $exception) {
            $this->flash('danger', $exception instanceof InvalidArgumentException ? $exception->getMessage() : 'Não foi possível concluir.');
        }
        $this->redirectTokens();
    }

    private function adminCreateToken(): void
    {
        $abilities = array_filter(array_map('trim', explode(',', (string) ($_POST['abilities'] ?? '*'))));
        $result = $this->auth->createTokenForUser((int) ($_POST['user_id'] ?? 0), (string) ($_POST['name'] ?? 'Token API'), $abilities ?: ['*'], $this->validDate($_POST['expires_at'] ?? null));
        $_SESSION['api_plain_token'] = $result['token'];
        $this->flash('success', 'Token criado. Copie agora, ele não será exibido novamente.');
    }

    private function adminRevokeToken(): void
    {
        $this->auth->revokeToken((int) ($_POST['id'] ?? 0));
        $this->flash('success', 'Token revogado.');
    }

    private function patientShow(array $auth, int $id): void
    {
        $stmt = $this->pdo->prepare('SELECT * FROM patients WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $patient = $stmt->fetch();
        if (!$patient) $this->error('Não encontrado.', 404);
        $this->success(['patient' => $this->patientPayload($patient, (string) $auth['user']['role'], true)]);
    }

    private function patientPayload(array $patient, string $role, bool $detail): array
    {
        $canSeeFull = in_array($role, ['admin', 'medico', 'enfermeiro'], true);
        $payload = [
            'id' => (int) $patient['id'],
            'full_name' => $patient['full_name'],
            'cpf' => $canSeeFull ? $patient['cpf'] : maskCpf($patient['cpf'] ?? null),
            'cns' => $canSeeFull ? $patient['cns'] : null,
            'birth_date' => $patient['birth_date'],
            'gender' => $patient['gender'],
            'phone' => $canSeeFull ? $patient['phone'] : maskPhone($patient['phone'] ?? null),
            'email' => $canSeeFull ? $patient['email'] : maskEmail($patient['email'] ?? null),
            'city' => $patient['city'] ?? null,
            'state' => $patient['state'] ?? null,
            'status' => $patient['status'],
        ];
        if ($detail && $canSeeFull) {
            $payload += [
                'mother_name' => $patient['mother_name'] ?? null,
                'emergency_contact_name' => $patient['emergency_contact_name'] ?? null,
                'emergency_contact_phone' => $patient['emergency_contact_phone'] ?? null,
                'address' => $patient['address'] ?? null,
                'number' => $patient['number'] ?? null,
                'neighborhood' => $patient['neighborhood'] ?? null,
            ];
        }
        return $payload;
    }

    private function authenticated(): array
    {
        $this->auth->assertRateLimit('api_general', 120, 60);
        try {
            return $this->auth->authenticateBearer();
        } catch (RuntimeException) {
            $this->error('Não autenticado.', 401);
        }
    }

    private function requireRole(array $auth, array $roles): void
    {
        if (!in_array((string) $auth['user']['role'], $roles, true)) {
            $this->audit('api_access_denied', 'api_tokens', (int) ($auth['token_id'] ?? 0), ['reason' => 'role_denied', 'role' => $auth['user']['role'] ?? null]);
            $this->error('Sem permissão.', 403);
        }
    }

    private function jsonInput(): array
    {
        $raw = file_get_contents('php://input') ?: '';
        $data = json_decode($raw, true);
        return is_array($data) ? $data : [];
    }

    public function success(array $data = [], int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => true, 'data' => $data], JSON_UNESCAPED_UNICODE);
        exit;
    }

    public function error(string $message, int $status): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'message' => $message], JSON_UNESCAPED_UNICODE);
        exit;
    }

    public function safeRun(callable $callback): void
    {
        try {
            $callback();
        } catch (RuntimeException $exception) {
            if ($exception->getMessage() === 'rate_limited') {
                $this->error('Muitas requisicoes. Tente novamente mais tarde.', 429);
            }
            $this->error('Erro interno.', 500);
        } catch (Throwable) {
            $this->error('Erro interno.', 500);
        }
    }

    private function users(): array
    {
        $stmt = $this->pdo->prepare("SELECT id, name, email, role FROM users WHERE status = 'ativo' ORDER BY name ASC");
        $stmt->execute();
        return $stmt->fetchAll();
    }

    private function validDate(mixed $value): ?string
    {
        $value = trim((string) $value);
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) ? $value : null;
    }

    private function csrf(): string
    {
        if (empty($_SESSION['api_tokens_csrf'])) $_SESSION['api_tokens_csrf'] = bin2hex(random_bytes(32));
        return (string) $_SESSION['api_tokens_csrf'];
    }

    private function validCsrf(string $token): bool
    {
        return !empty($_SESSION['api_tokens_csrf']) && hash_equals((string) $_SESSION['api_tokens_csrf'], $token);
    }

    private function flash(string $type, string $message): void
    {
        $_SESSION['api_tokens_flash'] = ['type' => $type, 'message' => $message];
    }

    private function consumeFlash(): ?array
    {
        $flash = $_SESSION['api_tokens_flash'] ?? null;
        unset($_SESSION['api_tokens_flash']);
        unset($_SESSION['api_plain_token']);
        return is_array($flash) ? $flash : null;
    }

    private function redirectTokens(): void
    {
        header('Location: api-tokens.php');
        exit;
    }

    private function audit(string $action, string $table, ?int $recordId, ?array $newData): void
    {
        try {
            $stmt = $this->pdo->prepare('INSERT INTO audit_logs (user_id, action, table_name, record_id, old_data, new_data, ip_address, user_agent, created_at) VALUES (:user_id, :action, :table_name, :record_id, NULL, :new_data, :ip_address, :user_agent, NOW())');
            $stmt->execute([
                'user_id' => $_SESSION['user_id'] ?? null,
                'action' => $action,
                'table_name' => $table,
                'record_id' => $recordId,
                'new_data' => $newData ? json_encode($newData, JSON_UNESCAPED_UNICODE) : null,
                'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
                'user_agent' => substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
            ]);
        } catch (Throwable) {
        }
    }
}
