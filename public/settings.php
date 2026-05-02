<?php
/**
 * NephroCore - Página protegida: Configurações.
 *
 * Mesmo que o menu esconda links sem permissão, esta página também valida
 * permissão no backend. Isso é essencial para segurança.
 */

declare(strict_types=1);

$basePath = is_dir(__DIR__ . '/app') ? __DIR__ : dirname(__DIR__);

define('BASE_PATH', $basePath);

require_once $basePath . '/app/Core/helpers.php';
require_once $basePath . '/app/Middleware/RoleMiddleware.php';

RoleMiddleware::check(['admin']);

$pageTitle = 'Configurações';
$moduleTitle = 'Configurações';
$moduleDescription = 'Área futura para configurações administrativas do sistema.';
$contentView = $basePath . '/app/Views/pages/placeholder.php';

require $basePath . '/app/Views/layouts/main.php';
