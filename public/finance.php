<?php
/** NephroCore - Modulo Financeiro. */
declare(strict_types=1);

$basePath = is_dir(__DIR__ . '/app') ? __DIR__ : dirname(__DIR__);
define('BASE_PATH', $basePath);

require_once $basePath . '/app/Core/helpers.php';
require_once $basePath . '/app/Middleware/RoleMiddleware.php';
require_once $basePath . '/app/Controllers/FinanceController.php';

RoleMiddleware::check(['admin', 'financeiro']);

try {
    /** @var PDO $pdo */
    $pdo = require $basePath . '/app/Core/Database.php';
    $controller = new FinanceController($pdo);
    $viewData = $controller->handle();
    extract($viewData, EXTR_SKIP);

    $pageTitle = 'Financeiro';
    $contentView = $basePath . '/app/Views/finance/index.php';
    $extraHead = '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">';
    $extraScripts = '<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>' . PHP_EOL
        . '<script src="' . e(asset('js/finance.js')) . '"></script>';

    require $basePath . '/app/Views/layouts/main.php';
} catch (Throwable $exception) {
    error_log('[' . date('Y-m-d H:i:s') . '] Erro em public/finance.php: ' . $exception->getMessage() . PHP_EOL, 3, $basePath . '/logs/database.log');
    http_response_code(500);
    echo 'Não foi possível carregar o módulo financeiro no momento.';
}
