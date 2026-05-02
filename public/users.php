<?php
/**
 * NephroCore - Módulo de Usuários.
 *
 * Esta página é exclusiva para administradores. Ela chama o controller,
 * recebe os dados e carrega a view dentro do layout principal.
 */

declare(strict_types=1);

$basePath = is_dir(__DIR__ . '/app') ? __DIR__ : dirname(__DIR__);

define('BASE_PATH', $basePath);

require_once $basePath . '/app/Core/helpers.php';
require_once $basePath . '/app/Middleware/RoleMiddleware.php';
require_once $basePath . '/app/Controllers/UserController.php';

// Segurança real: o backend bloqueia qualquer perfil que não seja admin.
RoleMiddleware::check(['admin']);

try {
    /** @var PDO $pdo */
    $pdo = require $basePath . '/app/Core/Database.php';

    $controller = new UserController($pdo);
    $viewData = $controller->handle();

    // Transforma as chaves do array em variaveis usadas pela view.
    extract($viewData, EXTR_SKIP);

    $pageTitle = 'Usuários';
    $contentView = $basePath . '/app/Views/users/index.php';

    // Bootstrap e carregado apenas aqui, porque este modulo usa componentes dele.
    $extraHead = '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">';
    $extraScripts = '<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>';

    require $basePath . '/app/Views/layouts/main.php';
} catch (Throwable $exception) {
    $logMessage = '[' . date('Y-m-d H:i:s') . '] Erro em public/users.php: ' . $exception->getMessage() . PHP_EOL;
    error_log($logMessage, 3, $basePath . '/logs/database.log');

    http_response_code(500);
    echo 'Não foi possível carregar o módulo de usuários no momento.';
}
