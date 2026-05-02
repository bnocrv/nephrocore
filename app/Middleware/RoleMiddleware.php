<?php
/**
 * NephroCore - Middleware de permissão por perfil.
 *
 * Este middleware protege paginas internas verificando se o perfil logado
 * esta dentro da lista de perfis permitidos para aquela area.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/Core/session.php';

class RoleMiddleware
{
    /**
     * Verifica login e permissão.
     *
     * Exemplo:
     * RoleMiddleware::check(['admin', 'medico']);
     */
    public static function check(array $allowedRoles): void
    {
        startSecureSession();

        // Se não existe usuário na sessão, a pessoa ainda não fez login.
        if (empty($_SESSION['user_id'])) {
            header('Location: login.php');
            exit;
        }

        $currentRole = (string) ($_SESSION['user_role'] ?? '');

        // in_array com terceiro parametro true faz comparacao estrita.
        if (!in_array($currentRole, $allowedRoles, true)) {
            http_response_code(403);
            $basePath = defined('BASE_PATH') ? BASE_PATH : dirname(__DIR__, 2);
            $forbiddenPage = is_file($basePath . '/403.php') ? $basePath . '/403.php' : $basePath . '/public/403.php';
            require $forbiddenPage;
            exit;
        }
    }
}
