<?php
/**
 * NephroCore - Servico de autenticacao da API REST.
 *
 * A API usa tokens Bearer. O token puro e exibido somente uma vez; no banco
 * salvamos apenas hash SHA-256 para reduzir risco em caso de vazamento.
 */

declare(strict_types=1);

class ApiAuthService
{
    private PDO $pdo;
    private string $rateDir;

    public function __construct(PDO $pdo, string $basePath)
    {
        $this->pdo = $pdo;
        $this->rateDir = $basePath . '/storage/api_rate_limits';
        if (!is_dir($this->rateDir)) {
            mkdir($this->rateDir, 0775, true);
        }
    }

    public function assertRateLimit(string $bucket, int $maxAttempts = 60, int $windowSeconds = 60): void
    {
        $ip = preg_replace('/[^a-zA-Z0-9_.:-]/', '_', (string) ($_SERVER['REMOTE_ADDR'] ?? 'local'));
        $file = $this->rateDir . '/' . sha1($bucket . '|' . $ip) . '.json';
        $now = time();
        $data = ['start' => $now, 'count' => 0];

        if (is_file($file)) {
            $decoded = json_decode((string) file_get_contents($file), true);
            if (is_array($decoded)) {
                $data = $decoded;
            }
        }

        if (($now - (int) ($data['start'] ?? 0)) > $windowSeconds) {
            $data = ['start' => $now, 'count' => 0];
        }

        $data['count'] = (int) ($data['count'] ?? 0) + 1;
        file_put_contents($file, json_encode($data));

        if ($data['count'] > $maxAttempts) {
            throw new RuntimeException('rate_limited');
        }
    }

    public function login(string $email, string $password, string $name = 'Token API', ?array $abilities = null, ?string $expiresAt = null): array
    {
        $stmt = $this->pdo->prepare('SELECT id, name, email, password, role, status FROM users WHERE email = :email LIMIT 1');
        $stmt->execute(['email' => strtolower(trim($email))]);
        $user = $stmt->fetch();

        if (!$user || $user['status'] !== 'ativo' || !password_verify($password, (string) $user['password'])) {
            $this->audit('api_access_denied', 'api_tokens', null, null, ['email' => $email, 'reason' => 'invalid_credentials']);
            throw new InvalidArgumentException('Credenciais invalidas.');
        }

        $token = $this->plainToken();
        $tokenId = $this->storeToken((int) $user['id'], $token, $name, $abilities, $expiresAt);
        $this->audit('api_login', 'api_tokens', $tokenId, null, ['user_id' => $user['id']]);

        unset($user['password']);
        return ['token' => $token, 'token_id' => $tokenId, 'user' => $user];
    }

    public function createTokenForUser(int $userId, string $name, ?array $abilities = null, ?string $expiresAt = null): array
    {
        if (!$this->userExists($userId)) {
            throw new InvalidArgumentException('Usuário não encontrado.');
        }

        $token = $this->plainToken();
        $tokenId = $this->storeToken($userId, $token, $name, $abilities, $expiresAt);
        return ['token' => $token, 'token_id' => $tokenId];
    }

    public function authenticateBearer(): array
    {
        $token = $this->bearerToken();
        if ($token === null) {
            $this->audit('api_access_denied', 'api_tokens', null, null, ['reason' => 'missing_token']);
            throw new RuntimeException('unauthenticated');
        }

        $hash = hash('sha256', $token);
        $stmt = $this->pdo->prepare(
            'SELECT at.*, u.name AS user_name, u.email, u.role, u.status AS user_status
             FROM api_tokens at
             INNER JOIN users u ON u.id = at.user_id
             WHERE at.token_hash = :hash
             LIMIT 1'
        );
        $stmt->execute(['hash' => $hash]);
        $row = $stmt->fetch();

        if (!$row || $row['status'] !== 'ativo' || $row['user_status'] !== 'ativo') {
            $this->audit('api_access_denied', 'api_tokens', null, null, ['reason' => 'invalid_token']);
            throw new RuntimeException('unauthenticated');
        }
        if (!empty($row['expires_at']) && strtotime((string) $row['expires_at']) < time()) {
            $this->audit('api_access_denied', 'api_tokens', (int) $row['id'], null, ['reason' => 'expired_token']);
            throw new RuntimeException('unauthenticated');
        }

        $update = $this->pdo->prepare('UPDATE api_tokens SET last_used_at = NOW() WHERE id = :id');
        $update->execute(['id' => $row['id']]);
        $this->audit('api_token_used', 'api_tokens', (int) $row['id'], null, ['endpoint' => $_SERVER['SCRIPT_NAME'] ?? 'api']);

        return [
            'token_id' => (int) $row['id'],
            'abilities' => $row['abilities'] ? json_decode((string) $row['abilities'], true) : [],
            'user' => [
                'id' => (int) $row['user_id'],
                'name' => $row['user_name'],
                'email' => $row['email'],
                'role' => $row['role'],
            ],
        ];
    }

    public function listTokens(array $filters = []): array
    {
        $where = [];
        $params = [];
        if (!empty($filters['user_id'])) {
            $where[] = 'at.user_id = :user_id';
            $params['user_id'] = (int) $filters['user_id'];
        }
        if (!empty($filters['status']) && in_array($filters['status'], ['ativo', 'revogado'], true)) {
            $where[] = 'at.status = :status';
            $params['status'] = $filters['status'];
        }
        $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
        $stmt = $this->pdo->prepare("SELECT at.id, at.user_id, at.name, at.abilities, at.last_used_at, at.expires_at, at.status, at.created_at, at.revoked_at, u.name AS user_name, u.email FROM api_tokens at INNER JOIN users u ON u.id = at.user_id {$whereSql} ORDER BY at.created_at DESC, at.id DESC LIMIT 500");
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function revokeToken(int $id): void
    {
        $stmt = $this->pdo->prepare("UPDATE api_tokens SET status = 'revogado', revoked_at = NOW() WHERE id = :id AND status = 'ativo'");
        $stmt->execute(['id' => $id]);
        $this->audit('api_token_revoked', 'api_tokens', $id, null, ['revoked' => true]);
    }

    private function storeToken(int $userId, string $token, string $name, ?array $abilities, ?string $expiresAt): int
    {
        $name = trim($name) ?: 'Token API';
        if ($expiresAt !== null && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $expiresAt)) {
            $expiresAt = null;
        }
        $stmt = $this->pdo->prepare(
            'INSERT INTO api_tokens (user_id, token_hash, name, abilities, expires_at, status, created_at)
             VALUES (:user_id, :token_hash, :name, :abilities, :expires_at, "ativo", NOW())'
        );
        $stmt->execute([
            'user_id' => $userId,
            'token_hash' => hash('sha256', $token),
            'name' => substr($name, 0, 120),
            'abilities' => $abilities ? json_encode(array_values($abilities), JSON_UNESCAPED_UNICODE) : null,
            'expires_at' => $expiresAt,
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    private function plainToken(): string
    {
        return 'nc_' . bin2hex(random_bytes(32));
    }

    private function bearerToken(): ?string
    {
        $header = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
        if ($header === '' && function_exists('apache_request_headers')) {
            $headers = apache_request_headers();
            $header = $headers['Authorization'] ?? $headers['authorization'] ?? '';
        }
        if (preg_match('/Bearer\s+(\S+)/i', (string) $header, $matches)) {
            return $matches[1];
        }
        return null;
    }

    private function userExists(int $userId): bool
    {
        $stmt = $this->pdo->prepare("SELECT id FROM users WHERE id = :id AND status = 'ativo' LIMIT 1");
        $stmt->execute(['id' => $userId]);
        return (bool) $stmt->fetch();
    }

    private function audit(string $action, string $table, ?int $recordId, ?array $oldData, ?array $newData): void
    {
        try {
            $stmt = $this->pdo->prepare('INSERT INTO audit_logs (user_id, action, table_name, record_id, old_data, new_data, ip_address, user_agent, created_at) VALUES (:user_id, :action, :table_name, :record_id, :old_data, :new_data, :ip_address, :user_agent, NOW())');
            $stmt->execute([
                'user_id' => $_SESSION['user_id'] ?? null,
                'action' => $action,
                'table_name' => $table,
                'record_id' => $recordId,
                'old_data' => $oldData ? json_encode($oldData, JSON_UNESCAPED_UNICODE) : null,
                'new_data' => $newData ? json_encode($newData, JSON_UNESCAPED_UNICODE) : null,
                'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
                'user_agent' => substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
            ]);
        } catch (Throwable) {
        }
    }
}
