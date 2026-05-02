<?php
/**
 * NephroCore - Controller do m de usus.
 *
 * Este controller concentra as regras de cadastro, edi, status, senha,
 * busca, paginacao e auditoria dos usus.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/Core/session.php';

class UserController
{
    private const PER_PAGE = 10;

    /** @var string[] */
    private array $allowedRoles = ['admin', 'medico', 'enfermeiro', 'recepcao', 'financeiro', 'estoque'];

    /** @var string[] */
    private array $allowedStatuses = ['ativo', 'inativo'];

    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        startSecureSession();
    }

    /**
     * Entrada principal do m.
     *
     * Se for POST, processa a a. Depois prepara os dados para a tela.
     */
    public function handle(): array
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->handlePost();
        }

        return $this->getPageData();
    }

    /**
     * Processa formuls enviados pela tela de usus.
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
                'create' => $this->createUser(),
                'update' => $this->updateUser(),
                'change_status' => $this->changeStatus(),
                'change_password' => $this->changePassword(),
                default => $this->setFlash('danger', 'Ação inválida.'),
            };
        } catch (InvalidArgumentException $exception) {
            $this->setFlash('danger', $exception->getMessage());
        } catch (Throwable $exception) {
            $this->logError('Erro no m de usus: ' . $exception->getMessage());
            $this->setFlash('danger', 'Não foi possível concluir a operação.');
        }

        $this->redirect();
    }

    /**
     * Monta os dados usados pela view.
     */
    private function getPageData(): array
    {
        $search = trim((string) ($_GET['search'] ?? ''));
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $offset = ($page - 1) * self::PER_PAGE;

        $whereSql = '';
        $params = [];

        if ($search !== '') {
            $whereSql = 'WHERE name LIKE :search OR email LIKE :search';
            $params['search'] = '%' . $search . '%';
        }

        $countStatement = $this->pdo->prepare("SELECT COUNT(*) FROM users {$whereSql}");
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
            "SELECT id, name, email, role, status, last_login_at, created_at, updated_at
             FROM users
             {$whereSql}
             ORDER BY name ASC
             LIMIT :limit OFFSET :offset"
        );

        foreach ($params as $key => $value) {
            $listStatement->bindValue(':' . $key, $value, PDO::PARAM_STR);
        }
        $listStatement->bindValue(':limit', self::PER_PAGE, PDO::PARAM_INT);
        $listStatement->bindValue(':offset', $offset, PDO::PARAM_INT);
        $listStatement->execute();

        $editingUser = null;
        $passwordUser = null;
        $screenAction = (string) ($_GET['action'] ?? '');
        $id = (int) ($_GET['id'] ?? 0);

        if ($screenAction === 'edit' && $id > 0) {
            $editingUser = $this->findUserById($id);
        }

        if ($screenAction === 'password' && $id > 0) {
            $passwordUser = $this->findUserById($id);
        }

        return [
            'users' => $listStatement->fetchAll(),
            'editingUser' => $editingUser,
            'passwordUser' => $passwordUser,
            'roles' => $this->allowedRoles,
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
     * Cadastra um novo usuário.
     */
    private function createUser(): void
    {
        $data = $this->validatedUserData(requirePassword: true);

        if ($this->emailExists($data['email'])) {
            $this->setFlash('danger', 'Este email já está em uso.');
            return;
        }

        $passwordHash = password_hash($data['password'], PASSWORD_DEFAULT);

        $statement = $this->pdo->prepare(
            'INSERT INTO users (name, email, password, role, status, created_at)
             VALUES (:name, :email, :password, :role, :status, NOW())'
        );
        $statement->execute([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $passwordHash,
            'role' => $data['role'],
            'status' => $data['status'],
        ]);

        $userId = (int) $this->pdo->lastInsertId();
        $this->audit('user_created', $userId, null, $this->safeAuditData($data));
        $this->setFlash('success', 'Usuário cadastrado com sucesso.');
    }

    /**
     * Atualiza dados cadastrais do usuário.
     */
    private function updateUser(): void
    {
        $userId = (int) ($_POST['id'] ?? 0);
        $oldUser = $this->findUserById($userId);

        if (!$oldUser) {
            $this->setFlash('danger', 'Usuário não encontrado.');
            return;
        }

        $data = $this->validatedUserData(requirePassword: false);

        if ($this->emailExists($data['email'], $userId)) {
            $this->setFlash('danger', 'Este email já está em uso.');
            return;
        }

        if ($this->isCurrentUser($userId) && $data['role'] !== 'admin') {
            $confirmation = (string) ($_POST['confirm_self_role_change'] ?? '');

            if ($confirmation !== 'CONFIRMAR') {
                $this->setFlash('danger', 'Por segurança, o admin logado não pode remover o próprio perfil admin sem confirmação explícita no código.');
                return;
            }
        }

        if ($this->isCurrentUser($userId) && $data['status'] === 'inativo') {
            $this->setFlash('danger', 'Você não pode inativar o próprio usuário logado.');
            return;
        }

        $password = (string) ($_POST['password'] ?? '');
        $passwordWasChanged = $password !== '';

        if ($passwordWasChanged) {
            $this->validatePassword($password);
            $statement = $this->pdo->prepare(
                'UPDATE users
                 SET name = :name, email = :email, role = :role, status = :status, password = :password
                 WHERE id = :id'
            );
            $statement->execute([
                'name' => $data['name'],
                'email' => $data['email'],
                'role' => $data['role'],
                'status' => $data['status'],
                'password' => password_hash($password, PASSWORD_DEFAULT),
                'id' => $userId,
            ]);
        } else {
            $statement = $this->pdo->prepare(
                'UPDATE users
                 SET name = :name, email = :email, role = :role, status = :status
                 WHERE id = :id'
            );
            $statement->execute([
                'name' => $data['name'],
                'email' => $data['email'],
                'role' => $data['role'],
                'status' => $data['status'],
                'id' => $userId,
            ]);
        }

        $newUser = $this->findUserById($userId);
        $this->audit('user_updated', $userId, $this->safeAuditData($oldUser), $this->safeAuditData($newUser ?? []));

        if ($passwordWasChanged) {
            $this->audit('user_password_changed', $userId, null, ['password_changed' => true]);
        }

        $this->setFlash('success', 'Usuário atualizado com sucesso.');
    }

    /**
     * Ativa ou inativa um usuário sem excluir fisicamente do banco.
     */
    private function changeStatus(): void
    {
        $userId = (int) ($_POST['id'] ?? 0);
        $newStatus = (string) ($_POST['status'] ?? '');
        $oldUser = $this->findUserById($userId);

        if (!$oldUser || !in_array($newStatus, $this->allowedStatuses, true)) {
            $this->setFlash('danger', 'Alteração de status inválida.');
            return;
        }

        if ($this->isCurrentUser($userId) && $newStatus === 'inativo') {
            $this->setFlash('danger', 'Você não pode inativar o próprio usuário logado.');
            return;
        }

        $statement = $this->pdo->prepare('UPDATE users SET status = :status WHERE id = :id');
        $statement->execute(['status' => $newStatus, 'id' => $userId]);

        $this->audit('user_status_changed', $userId, ['status' => $oldUser['status']], ['status' => $newStatus]);
        $this->setFlash('success', 'Status do usuário atualizado com sucesso.');
    }

    /**
     * Altera senha sem exibir nem registrar o valor digitado.
     */
    private function changePassword(): void
    {
        $userId = (int) ($_POST['id'] ?? 0);
        $password = (string) ($_POST['password'] ?? '');

        if (!$this->findUserById($userId)) {
            $this->setFlash('danger', 'Usuário não encontrado.');
            return;
        }

        $this->validatePassword($password);

        $statement = $this->pdo->prepare('UPDATE users SET password = :password WHERE id = :id');
        $statement->execute([
            'password' => password_hash($password, PASSWORD_DEFAULT),
            'id' => $userId,
        ]);

        $this->audit('user_password_changed', $userId, null, ['password_changed' => true]);
        $this->setFlash('success', 'Senha alterada com sucesso.');
    }

    /**
     * Valida dados principais do usuário.
     */
    private function validatedUserData(bool $requirePassword): array
    {
        $name = trim((string) ($_POST['name'] ?? ''));
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $role = (string) ($_POST['role'] ?? '');
        $status = (string) ($_POST['status'] ?? '');
        $password = (string) ($_POST['password'] ?? '');

        if ($name === '') {
            throw new InvalidArgumentException('Nome obrigatório.');
        }

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Email obrigatório e válido.');
        }

        if (!in_array($role, $this->allowedRoles, true)) {
            throw new InvalidArgumentException('Perfil inválido.');
        }

        if (!in_array($status, $this->allowedStatuses, true)) {
            throw new InvalidArgumentException('Status inválido.');
        }

        if ($requirePassword || $password !== '') {
            $this->validatePassword($password);
        }

        return compact('name', 'email', 'role', 'status', 'password');
    }

    private function validatePassword(string $password): void
    {
        if (strlen($password) < 8) {
            throw new InvalidArgumentException('A senha deve ter no mínimo 8 caracteres.');
        }
    }

    private function findUserById(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }

        $statement = $this->pdo->prepare(
            'SELECT id, name, email, role, status, last_login_at, created_at, updated_at
             FROM users
             WHERE id = :id
             LIMIT 1'
        );
        $statement->execute(['id' => $id]);
        $user = $statement->fetch();

        return $user ?: null;
    }

    private function emailExists(string $email, ?int $ignoreUserId = null): bool
    {
        $sql = 'SELECT id FROM users WHERE email = :email';
        $params = ['email' => $email];

        if ($ignoreUserId !== null) {
            $sql .= ' AND id <> :id';
            $params['id'] = $ignoreUserId;
        }

        $sql .= ' LIMIT 1';
        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);

        return (bool) $statement->fetch();
    }

    private function isCurrentUser(int $userId): bool
    {
        return (int) ($_SESSION['user_id'] ?? 0) === $userId;
    }

    /**
     * Registra auditoria sem gravar senha ou hash.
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
                'table_name' => 'users',
                'record_id' => $recordId,
                'old_data' => $oldData === null ? null : json_encode($oldData, JSON_UNESCAPED_UNICODE),
                'new_data' => $newData === null ? null : json_encode($newData, JSON_UNESCAPED_UNICODE),
                'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
                'user_agent' => substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
            ]);
        } catch (Throwable $exception) {
            $this->logError('Erro ao registrar auditoria de usus: ' . $exception->getMessage());
        }
    }

    /**
     * Remove campos sensveis antes de salvar auditoria.
     */
    private function safeAuditData(array $data): array
    {
        unset($data['password']);
        return $data;
    }

    private function getCsrfToken(): string
    {
        if (empty($_SESSION['users_csrf_token'])) {
            $_SESSION['users_csrf_token'] = bin2hex(random_bytes(32));
        }

        return (string) $_SESSION['users_csrf_token'];
    }

    private function isValidCsrfToken(string $token): bool
    {
        return !empty($_SESSION['users_csrf_token']) && hash_equals((string) $_SESSION['users_csrf_token'], $token);
    }

    private function setFlash(string $type, string $message): void
    {
        $_SESSION['users_flash'] = ['type' => $type, 'message' => $message];
    }

    private function consumeFlash(): ?array
    {
        $flash = $_SESSION['users_flash'] ?? null;
        unset($_SESSION['users_flash']);

        return is_array($flash) ? $flash : null;
    }

    private function redirect(): void
    {
        header('Location: users.php');
        exit;
    }

    private function logError(string $message): void
    {
        $logMessage = '[' . date('Y-m-d H:i:s') . '] ' . $message . PHP_EOL;
        error_log($logMessage, 3, dirname(__DIR__, 2) . '/logs/database.log');
    }
}