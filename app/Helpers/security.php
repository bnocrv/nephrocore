<?php
/**
 * NephroCore - Helpers de segurança e UX.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/Core/session.php';

if (!function_exists('e')) {
    function e(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('redirect')) {
    function redirect(string $url): void
    {
        header('Location: ' . $url);
        exit;
    }
}

if (!function_exists('isPost')) {
    function isPost(): bool
    {
        return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
    }
}

if (!function_exists('currentUser')) {
    function currentUser(): ?array
    {
        startSecureSession();
        if (empty($_SESSION['user_id'])) {
            return null;
        }
        return ['id' => $_SESSION['user_id'], 'name' => $_SESSION['user_name'] ?? '', 'role' => $_SESSION['user_role'] ?? ''];
    }
}

if (!function_exists('hasRole')) {
    function hasRole(array $roles): bool
    {
        $user = currentUser();
        return $user !== null && in_array((string) $user['role'], $roles, true);
    }
}

if (!function_exists('old')) {
    function old(string $key, string $default = ''): string
    {
        return (string) ($_SESSION['old'][$key] ?? $default);
    }
}

if (!function_exists('flash')) {
    function flash(string $type, string $message): void
    {
        startSecureSession();
        $_SESSION['flash'] = ['type' => $type, 'message' => $message];
    }
}

if (!function_exists('getFlash')) {
    function getFlash(): ?array
    {
        startSecureSession();
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        return is_array($flash) ? $flash : null;
    }
}

if (!function_exists('maskCpf')) {
    function maskCpf(?string $cpf): string
    {
        $digits = preg_replace('/\D+/', '', (string) $cpf);
        if (strlen((string) $digits) !== 11) {
            return $cpf ? '***' : '';
        }
        return '***.' . substr($digits, 3, 3) . '.' . substr($digits, 6, 3) . '-**';
    }
}

if (!function_exists('maskEmail')) {
    function maskEmail(?string $email): string
    {
        $email = trim((string) $email);
        if ($email === '' || !str_contains($email, '@')) {
            return $email;
        }
        [$name, $domain] = explode('@', $email, 2);
        return substr($name, 0, 1) . '****@' . $domain;
    }
}

if (!function_exists('maskPhone')) {
    function maskPhone(?string $phone): string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);
        if (strlen((string) $digits) < 10) {
            return $phone ? '*****' : '';
        }
        return '(' . substr($digits, 0, 2) . ') *****-' . substr($digits, -4);
    }
}
