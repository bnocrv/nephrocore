<?php
/**
 * NephroCore - Compatibilidade para iniciar sessão segura.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/Security/SecureSession.php';

if (!function_exists('startSecureSession')) {
    function startSecureSession(): void
    {
        SecureSession::start();
    }
}
