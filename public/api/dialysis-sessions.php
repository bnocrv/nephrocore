<?php
declare(strict_types=1);

$basePath = is_dir(dirname(__DIR__) . '/app') ? dirname(__DIR__) : dirname(__DIR__, 2);
define('BASE_PATH', $basePath);

try {
    require_once $basePath . '/app/Controllers/ApiController.php';
    /** @var PDO $pdo */
    $pdo = require $basePath . '/app/Core/Database.php';
    $api = new ApiController($pdo, $basePath);
    $api->safeRun(fn() => $api->dialysisSessions());
} catch (Throwable) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'message' => 'Erro interno.'], JSON_UNESCAPED_UNICODE);
}
