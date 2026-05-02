<?php
/** NephroCore - LGPD e Privacidade. */
declare(strict_types=1);

$basePath = is_dir(__DIR__ . '/app') ? __DIR__ : dirname(__DIR__);
define('BASE_PATH', $basePath);

require_once $basePath . '/app/Core/helpers.php';
require_once $basePath . '/app/Middleware/RoleMiddleware.php';
require_once $basePath . '/app/Controllers/PrivacyController.php';

RoleMiddleware::check(['admin']);

try {
    /** @var PDO $pdo */
    $pdo = require $basePath . '/app/Core/Database.php';
    $controller = new PrivacyController($pdo);
    $viewData = $controller->handle();
    extract($viewData, EXTR_SKIP);

    $pageTitle = 'LGPD e Privacidade';
    $contentView = $basePath . '/app/Views/privacy/index.php';
    $extraHead = '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">';
    $extraScripts = '<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>';

    require $basePath . '/app/Views/layouts/main.php';
} catch (Throwable $exception) {
    error_log('[' . date('Y-m-d H:i:s') . '] Erro em public/privacy.php: ' . $exception->getMessage() . PHP_EOL, 3, $basePath . '/logs/app.log');
    http_response_code(500);
    echo 'Não foi possível carregar a tela de privacidade no momento.';
}
