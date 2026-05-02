<?php
/**
 * NephroCore - Endpoint unico para exportacao PDF.
 *
 * Exemplos:
 * - pdf.php?type=patient&id=1
 * - pdf.php?type=session&id=10
 * - pdf.php?type=finance
 */

declare(strict_types=1);

$basePath = is_dir(__DIR__ . '/app') ? __DIR__ : dirname(__DIR__);
define('BASE_PATH', $basePath);

require_once $basePath . '/app/Core/helpers.php';
require_once $basePath . '/app/Middleware/AuthMiddleware.php';
require_once $basePath . '/app/Controllers/PdfController.php';

AuthMiddleware::requireLogin();

try {
    /** @var PDO $pdo */
    $pdo = require $basePath . '/app/Core/Database.php';
    $controller = new PdfController($pdo, $basePath);
    $controller->handle();
} catch (InvalidArgumentException $exception) {
    http_response_code(400);
    echo e($exception->getMessage());
} catch (RuntimeException $exception) {
    if (http_response_code() < 400) {
        http_response_code(500);
    }
    echo e($exception->getMessage());
} catch (Throwable $exception) {
    error_log('[' . date('Y-m-d H:i:s') . '] Erro em public/pdf.php: ' . $exception->getMessage() . PHP_EOL, 3, $basePath . '/logs/app.log');
    http_response_code(500);
    echo 'Não foi possível gerar o PDF no momento.';
}
