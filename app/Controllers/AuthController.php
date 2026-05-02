<?php
/**
 * NephroCore - Controller de autenticacao.
 *
 * O controller concentra a regra de neg do login e logout.
 * As páginas públicas apenas chamam esses métodos.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/Core/session.php';
require_once dirname(__DIR__) . '/Security/Csrf.php';
require_once dirname(__DIR__) . '/Security/RateLimiter.php';
require_once dirname(__DIR__) . '/Security/SecureSession.php';

class AuthController
{
    private ?PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo;
    }

    /**
     * Mostra a tela de login.
     */
    public function showLogin(?string $error = null, string $oldEmail = ''): void
    {
        startSecureSession();

        if ($this->isLoggedIn()) {
            header('Location: dashboard.php');
            exit;
        }

        $csrfToken = Csrf::generateToken('login');
        require dirname(__DIR__) . '/Views/auth/login.php';
    }

    /**
     * Processa o formulário de login.
     */
    public function login(): void
    {
        startSecureSession();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: login.php');
            exit;
        }

        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $csrfToken = (string) ($_POST['csrf_token'] ?? '');

        if (!Csrf::validateToken($csrfToken, 'login')) {
            $this->showLogin('Credenciais inválidas', $email);
            return;
        }

        if ($email === '' || $password === '') {
            $this->showLogin('Credenciais inválidas', $email);
            return;
        }

        try {
            if (!$this->pdo instanceof PDO) {
                throw new RuntimeException('Conexão PDO não disponível.');
            }

            $ipAddress = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
            $rateLimiter = new RateLimiter($this->pdo);

            if ($rateLimiter->tooManyAttempts($email, $ipAddress)) {
                $this->showLogin('Muitas tentativas. Tente novamente mais tarde.', $email);
                return;
            }

            // Prepared statement protege contra SQL Injection.
            $statement = $this->pdo->prepare(
                'SELECT id, name, email, password, role, status
                 FROM users
                 WHERE email = :email
                 LIMIT 1'
            );
            $statement->execute(['email' => $email]);
            $user = $statement->fetch();

            $isValidUser = $user
                && $user['status'] === 'ativo'
                && password_verify($password, $user['password']);

            if (!$isValidUser) {
                // Mensagem genérica: não informamos se email existe, senha falhou ou usuário está inativo.
                $rateLimiter->record($email, $ipAddress, false);
                $this->showLogin('Credenciais inválidas', $email);
                return;
            }

            $rateLimiter->record($email, $ipAddress, true);
            $rateLimiter->clearFailures($email, $ipAddress);

            // Evita fixação de sessão criando um novo ID após autenticar.
            SecureSession::regenerate();

            $_SESSION['user_id'] = (int) $user['id'];
            $_SESSION['user_name'] = (string) $user['name'];
            $_SESSION['user_role'] = (string) $user['role'];

            $this->updateLastLogin((int) $user['id']);
            $this->registerLoginAudit((int) $user['id']);

            header('Location: dashboard.php');
            exit;
        } catch (Throwable $exception) {
            $this->logError('Erro no login: ' . $exception->getMessage());
            $this->showLogin('Credenciais inválidas', $email);
        }
    }

    /**
     * Encerra a sessão do usuário e redireciona para o login.
     */
    public function logout(): void
    {
        startSecureSession();

        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                (bool) $params['secure'],
                (bool) $params['httponly']
            );
        }

        SecureSession::destroy();

        header('Location: login.php');
        exit;
    }

    private function isLoggedIn(): bool
    {
        return !empty($_SESSION['user_id']);
    }

    private function getCsrfToken(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return (string) $_SESSION['csrf_token'];
    }

    private function isValidCsrfToken(string $token): bool
    {
        return !empty($_SESSION['csrf_token']) && hash_equals((string) $_SESSION['csrf_token'], $token);
    }

    private function updateLastLogin(int $userId): void
    {
        try {
            $statement = $this->pdo->prepare('UPDATE users SET last_login_at = NOW() WHERE id = :id');
            $statement->execute(['id' => $userId]);
        } catch (Throwable $exception) {
            $this->logError('Erro ao atualizar last_login_at: ' . $exception->getMessage());
        }
    }

    /**
     * Registra o login em audit_logs para trilha de auditoria.
     */
    private function registerLoginAudit(int $userId): void
    {
        try {
            $statement = $this->pdo->prepare(
                'INSERT INTO audit_logs (user_id, action, ip_address, user_agent, created_at)
                 VALUES (:user_id, :action, :ip_address, :user_agent, NOW())'
            );

            $statement->execute([
                'user_id' => $userId,
                'action' => 'login',
                'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
                'user_agent' => substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
            ]);
        } catch (Throwable $exception) {
            $this->logError('Erro ao registrar login em audit_logs: ' . $exception->getMessage());
        }
    }

    private function logError(string $message): void
    {
        $logMessage = '[' . date('Y-m-d H:i:s') . '] ' . $message . PHP_EOL;
        error_log($logMessage, 3, dirname(__DIR__, 2) . '/logs/database.log');
    }
}