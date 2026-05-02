<?php
/**
 * NephroCore - M de Pacientes.
 *
 * Esta página permite cadastrar, listar, editar, visualizar e alterar status
 * de pacientes. O prontuário ainda não é criado nesta etapa.
 */

declare(strict_types=1);

$basePath = is_dir(__DIR__ . '/app') ? __DIR__ : dirname(__DIR__);

define('BASE_PATH', $basePath);

require_once $basePath . '/app/Core/helpers.php';
require_once $basePath . '/app/Middleware/RoleMiddleware.php';
require_once $basePath . '/app/Controllers/PatientController.php';

// Segurança real: a permissão é validada no backend, não apenas no menu.
RoleMiddleware::check(['admin', 'medico', 'enfermeiro', 'recepcao']);

try {
    /** @var PDO $pdo */
    $pdo = require $basePath . '/app/Core/Database.php';

    $controller = new PatientController($pdo);
    $viewData = $controller->handle();

    // Transforma as chaves do array em variaveis usadas pela view.
    extract($viewData, EXTR_SKIP);

    $pageTitle = 'Pacientes';
    $contentView = $basePath . '/app/Views/patients/index.php';

    // Bootstrap e as máscaras são carregados apenas no módulo de pacientes.
    $extraHead = '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">';
    $extraScripts = '<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>' . PHP_EOL
        . '<script src="' . e(asset('js/patients.js')) . '"></script>';

    require $basePath . '/app/Views/layouts/main.php';
} catch (Throwable $exception) {
    $logMessage = '[' . date('Y-m-d H:i:s') . '] Erro em public/patients.php: ' . $exception->getMessage() . PHP_EOL;
    error_log($logMessage, 3, $basePath . '/logs/database.log');

    http_response_code(500);
    echo 'Não foi possível carregar o módulo de pacientes no momento.';
}