<?php
/**
 * NephroCore - Limitador de tentativas de login.
 */

declare(strict_types=1);

class RateLimiter
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->ensureTable();
    }

    public function tooManyAttempts(string $email, string $ip): bool
    {
        $this->cleanup();
        $statement = $this->pdo->prepare(
            'SELECT COUNT(*) FROM login_attempts
             WHERE email = :email AND ip_address = :ip AND success = 0
             AND attempted_at >= DATE_SUB(NOW(), INTERVAL 15 MINUTE)'
        );
        $statement->execute(['email' => $email, 'ip' => $ip]);
        return (int) $statement->fetchColumn() >= 5;
    }

    public function record(string $email, string $ip, bool $success): void
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO login_attempts (email, ip_address, attempted_at, success)
             VALUES (:email, :ip, NOW(), :success)'
        );
        $statement->execute(['email' => $email, 'ip' => $ip, 'success' => $success ? 1 : 0]);
    }

    public function clearFailures(string $email, string $ip): void
    {
        $statement = $this->pdo->prepare('DELETE FROM login_attempts WHERE email = :email AND ip_address = :ip AND success = 0');
        $statement->execute(['email' => $email, 'ip' => $ip]);
    }


    private function ensureTable(): void
    {
        $this->pdo->exec("CREATE TABLE IF NOT EXISTS login_attempts (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            email VARCHAR(160) NOT NULL,
            ip_address VARCHAR(45) NOT NULL,
            attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            success TINYINT(1) NOT NULL DEFAULT 0,
            INDEX login_attempts_email_ip_index (email, ip_address),
            INDEX login_attempts_attempted_at_index (attempted_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }
    private function cleanup(): void
    {
        $this->pdo->exec('DELETE FROM login_attempts WHERE attempted_at < DATE_SUB(NOW(), INTERVAL 1 DAY)');
    }
}