<?php
/**
 * NephroCore - Middleware de autenticacao.
 *
 * Middleware é uma camada que roda antes da página protegida.
 * Aqui verificamos se existe usuário logado na sessão.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/Core/session.php';

class AuthMiddleware
{
    /**
     * Bloqueia acesso de visitantes e redireciona para login.php.
     */
    public static function requireLogin(): void
    {
        startSecureSession();

        if (empty($_SESSION['user_id'])) {
            header('Location: login.php');
            exit;
        }
    }
}