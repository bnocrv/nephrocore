<?php
/**
 * NephroCore - Logout.
 *
 * Encerra a sessão atual e envia o usuário de volta para o login.
 * O logout não depende do banco, para funcionar mesmo se o MySQL estiver fora.
 */

declare(strict_types=1);

$basePath = is_dir(__DIR__ . '/app') ? __DIR__ : dirname(__DIR__);

require_once $basePath . '/app/Controllers/AuthController.php';

$controller = new AuthController();
$controller->logout();