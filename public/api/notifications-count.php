<?php
/**
 * NephroCore - API simples para contador de notificações não lidas.
 *
 * Retorna JSON para o JavaScript atualizar o sino sem recarregar a página.
 */

declare(strict_types=1);

$basePath = is_dir(dirname(__DIR__) . '/app') ? dirname(__DIR__) : dirname(__DIR__, 2);
define('BASE_PATH', $basePath);

require_once $basePath . '/app/Core/session.php';
require_once $basePath . '/app/Services/NotificationService.php';

header('Content-Type: application/json; charset=utf-8');
startSecureSession();

if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['count' => 0], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    /** @var PDO $pdo */
    $pdo = require $basePath . '/app/Core/Database.php';
    $service = new NotificationService($pdo);

    // Gera alertas sem duplicar no mesmo dia e devolve apenas o contador necessario.
    $service->generateAutomaticAlerts();
    $count = $service->getUnreadCount((int) $_SESSION['user_id'], (string) ($_SESSION['user_role'] ?? ''));
    echo json_encode(['count' => $count], JSON_UNESCAPED_UNICODE);
} catch (Throwable $exception) {
    error_log('[' . date('Y-m-d H:i:s') . '] Erro em notifications-count.php: ' . $exception->getMessage() . PHP_EOL, 3, $basePath . '/logs/app.log');
    http_response_code(500);
    echo json_encode(['count' => 0], JSON_UNESCAPED_UNICODE);
}
