<?php
/**
 * NephroCore - Dashboard protegido.
 *
 * Esta página só pode ser acessada por usuários autenticados.
 */

declare(strict_types=1);

$basePath = is_dir(__DIR__ . '/app') ? __DIR__ : dirname(__DIR__);

define('BASE_PATH', $basePath);

require_once $basePath . '/app/Core/helpers.php';
require_once $basePath . '/app/Middleware/RoleMiddleware.php';

RoleMiddleware::check(['admin', 'medico', 'enfermeiro', 'recepcao', 'financeiro', 'estoque']);

$pageTitle = 'Dashboard';
$contentView = $basePath . '/app/Views/pages/auth-dashboard.php';

require $basePath . '/app/Views/layouts/main.php';
