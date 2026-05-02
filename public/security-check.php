<?php
/** NephroCore - Checklist de segurança. */
declare(strict_types=1);

$basePath = is_dir(__DIR__ . '/app') ? __DIR__ : dirname(__DIR__);
define('BASE_PATH', $basePath);

require_once $basePath . '/app/Core/helpers.php';
require_once $basePath . '/app/Middleware/RoleMiddleware.php';
require_once $basePath . '/app/Security/Csrf.php';

RoleMiddleware::check(['admin']);

$checks = [];
try { $pdo = require $basePath . '/app/Core/Database.php'; $checks['Conexão PDO ativa'] = $pdo instanceof PDO; } catch (Throwable $e) { $checks['Conexão PDO ativa'] = false; }
$checks['Pasta storage existe'] = is_dir($basePath . '/storage');
$checks['Pasta logs existe'] = is_dir($basePath . '/logs');
$checks['Pasta backups existe'] = is_dir($basePath . '/storage/backups');
$checks['storage gravável'] = is_writable($basePath . '/storage');
$checks['logs gravável'] = is_writable($basePath . '/logs');
$checks['backups gravável'] = is_writable($basePath . '/storage/backups');
$checks['CSRF ativo'] = Csrf::generateToken('security_check') !== '';
$checks['Usuário logado'] = !empty($_SESSION['user_id']);
$checks['PDO MySQL ativo'] = extension_loaded('pdo_mysql');
$phpVersion = PHP_VERSION;
$currentRole = (string) ($_SESSION['user_role'] ?? '');

$pageTitle = 'Security Check';
$extraHead = '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">';
$extraScripts = '<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>';
$contentView = $basePath . '/app/Views/pages/security-check.php';
require $basePath . '/app/Views/layouts/main.php';
