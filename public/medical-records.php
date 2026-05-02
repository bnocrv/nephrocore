<?php
/**
 * NephroCore - Módulo de Prontuário Eletrônico.
 *
 * Esta página é protegida por perfil e permite apenas criar/listar registros.
 * Não existe edição nem exclusão de prontuário nesta regra.
 */

declare(strict_types=1);

$basePath = is_dir(__DIR__ . '/app') ? __DIR__ : dirname(__DIR__);

define('BASE_PATH', $basePath);

require_once $basePath . '/app/Core/helpers.php';
require_once $basePath . '/app/Middleware/RoleMiddleware.php';
require_once $basePath . '/app/Controllers/MedicalRecordController.php';

// Segurança real: apenas perfis autorizados acessam o prontuário.
RoleMiddleware::check(['admin', 'medico', 'enfermeiro']);

try {
    /** @var PDO $pdo */
    $pdo = require $basePath . '/app/Core/Database.php';

    $controller = new MedicalRecordController($pdo);
    $viewData = $controller->handle();

    // Transforma as chaves do array em variaveis usadas pela view.
    extract($viewData, EXTR_SKIP);

    $pageTitle = 'Prontuário';
    $contentView = $basePath . '/app/Views/medical_records/index.php';

    $extraHead = '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">';
    $extraScripts = '<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>';

    require $basePath . '/app/Views/layouts/main.php';
} catch (Throwable $exception) {
    $logMessage = '[' . date('Y-m-d H:i:s') . '] Erro em public/medical-records.php: ' . $exception->getMessage() . PHP_EOL;
    error_log($logMessage, 3, $basePath . '/logs/database.log');

    http_response_code(500);
    echo 'Não foi possível carregar o módulo de prontuário no momento.';
}