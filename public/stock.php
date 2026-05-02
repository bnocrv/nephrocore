<?php
/**
 * NephroCore - Modulo de Estoque.
 *
 * Página protegida para controle de medicamentos, materiais e insumos.
 */

declare(strict_types=1);

$basePath = is_dir(__DIR__ . '/app') ? __DIR__ : dirname(__DIR__);

define('BASE_PATH', $basePath);

require_once $basePath . '/app/Core/helpers.php';
require_once $basePath . '/app/Middleware/RoleMiddleware.php';
require_once $basePath . '/app/Controllers/StockController.php';

RoleMiddleware::check(['admin', 'estoque', 'enfermeiro', 'medico']);

try {
    /** @var PDO $pdo */
    $pdo = require $basePath . '/app/Core/Database.php';

    $controller = new StockController($pdo);
    $viewData = $controller->handle();
    extract($viewData, EXTR_SKIP);

    $pageTitle = 'Estoque';
    $contentView = $basePath . '/app/Views/stock/index.php';
    $extraHead = '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">';
    $extraScripts = '<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>';

    require $basePath . '/app/Views/layouts/main.php';
} catch (Throwable $exception) {
    $logMessage = '[' . date('Y-m-d H:i:s') . '] Erro em public/stock.php: ' . $exception->getMessage() . PHP_EOL;
    error_log($logMessage, 3, $basePath . '/logs/database.log');

    http_response_code(500);
    echo 'Não foi possível carregar o módulo de estoque no momento.';
}
