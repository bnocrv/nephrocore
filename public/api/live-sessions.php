<?php
/** Endpoint JSON do Painel em Tempo Real. */
declare(strict_types=1);

$basePath = is_dir(dirname(__DIR__) . '/app') ? dirname(__DIR__) : dirname(__DIR__, 2);
define('BASE_PATH', $basePath);

require_once $basePath . '/app/Middleware/RoleMiddleware.php';
require_once $basePath . '/app/Controllers/LivePanelController.php';

header('Content-Type: application/json; charset=UTF-8');

try {
    RoleMiddleware::check(['admin', 'medico', 'enfermeiro']);
    /** @var PDO $pdo */
    $pdo = require $basePath . '/app/Core/Database.php';
    $controller = new LivePanelController($pdo);

    echo json_encode([
        'success' => true,
        'updated_at' => date('H:i:s'),
        'sessions' => $controller->todaySessions(),
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $exception) {
    error_log('[' . date('Y-m-d H:i:s') . '] Erro API live-sessions: ' . $exception->getMessage() . PHP_EOL, 3, $basePath . '/logs/app.log');
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Não foi possível carregar as sessões.'], JSON_UNESCAPED_UNICODE);
}
