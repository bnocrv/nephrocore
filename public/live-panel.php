<?php
/** NephroCore - Painel em Tempo Real. */
declare(strict_types=1);

$basePath = is_dir(__DIR__ . '/app') ? __DIR__ : dirname(__DIR__);
define('BASE_PATH', $basePath);

require_once $basePath . '/app/Core/helpers.php';
require_once $basePath . '/app/Middleware/RoleMiddleware.php';
require_once $basePath . '/app/Controllers/LivePanelController.php';

RoleMiddleware::check(['admin', 'medico', 'enfermeiro']);

try {
    /** @var PDO $pdo */
    $pdo = require $basePath . '/app/Core/Database.php';
    $controller = new LivePanelController($pdo);
    $controller->auditAccess();

    $pageTitle = 'Painel em Tempo Real';
    $contentView = $basePath . '/app/Views/live_panel/index.php';
    $extraHead = '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">';
    $extraScripts = '<script src="' . e(asset('js/live-panel.js')) . '"></script>';
    require $basePath . '/app/Views/layouts/main.php';
} catch (Throwable $exception) {
    error_log('[' . date('Y-m-d H:i:s') . '] Erro live-panel: ' . $exception->getMessage() . PHP_EOL, 3, $basePath . '/logs/app.log');
    http_response_code(500);
    echo 'Não foi possível carregar o painel em tempo real.';
}
