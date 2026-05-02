<?php
/**
 * NephroCore - P publica de login.
 *
 * GET mostra o formulário. POST processa email e senha.
 */

declare(strict_types=1);

$basePath = is_dir(__DIR__ . '/app') ? __DIR__ : dirname(__DIR__);

try {
    /** @var PDO $pdo */
    $pdo = require $basePath . '/app/Core/Database.php';
    require_once $basePath . '/app/Controllers/AuthController.php';

    $controller = new AuthController($pdo);

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $controller->login();
        exit;
    }

    $controller->showLogin();
} catch (Throwable $exception) {
    $logMessage = '[' . date('Y-m-d H:i:s') . '] Erro em public/login.php: ' . $exception->getMessage() . PHP_EOL;
    error_log($logMessage, 3, $basePath . '/logs/database.log');

    http_response_code(500);
    echo 'Não foi possível carregar o login no momento.';
}