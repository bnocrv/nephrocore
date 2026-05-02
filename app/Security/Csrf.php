<?php
/**
 * NephroCore - Proteção CSRF.
 *
 * CSRF impede que outro site envie formulários em nome do usuário logado.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/Core/session.php';

class Csrf
{
    public static function generateToken(string $key = 'default'): string
    {
        startSecureSession();
        $sessionKey = self::sessionKey($key);

        if (empty($_SESSION[$sessionKey])) {
            $_SESSION[$sessionKey] = bin2hex(random_bytes(32));
        }

        return (string) $_SESSION[$sessionKey];
    }

    public static function validateToken(?string $token, string $key = 'default'): bool
    {
        startSecureSession();
        $sessionKey = self::sessionKey($key);

        return !empty($_SESSION[$sessionKey])
            && is_string($token)
            && hash_equals((string) $_SESSION[$sessionKey], $token);
    }

    public static function inputField(string $key = 'default'): string
    {
        $token = htmlspecialchars(self::generateToken($key), ENT_QUOTES, 'UTF-8');
        return '<input type="hidden" name="csrf_token" value="' . $token . '">';
    }

    private static function sessionKey(string $key): string
    {
        return 'csrf_' . preg_replace('/[^a-zA-Z0-9_]/', '_', $key);
    }
}
