<?php
/**
 * NephroCore - Backup administrativo.
 *
 * Gera backup SQL simples em PHP e permite download seguro apenas para admin.
 */

declare(strict_types=1);

$basePath = is_dir(__DIR__ . '/app') ? __DIR__ : dirname(__DIR__);
define('BASE_PATH', $basePath);

require_once $basePath . '/app/Core/helpers.php';
require_once $basePath . '/app/Middleware/RoleMiddleware.php';
require_once $basePath . '/app/Security/Csrf.php';
require_once $basePath . '/app/Core/Logger.php';

RoleMiddleware::check(['admin']);

/** @var PDO $pdo */
$pdo = require $basePath . '/app/Core/Database.php';
$backupDir = $basePath . '/storage/backups';
if (!is_dir($backupDir)) {
    mkdir($backupDir, 0775, true);
}

function auditBackup(PDO $pdo, string $action, array $data = []): void
{
    try {
        $stmt = $pdo->prepare('INSERT INTO audit_logs (user_id, action, table_name, new_data, ip_address, user_agent, created_at) VALUES (:user_id,:action,:table_name,:new_data,:ip,:ua,NOW())');
        $stmt->execute([
            'user_id' => $_SESSION['user_id'] ?? null,
            'action' => $action,
            'table_name' => 'backups',
            'new_data' => json_encode($data, JSON_UNESCAPED_UNICODE),
            'ip' => $_SERVER['REMOTE_ADDR'] ?? null,
            'ua' => substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
        ]);
    } catch (Throwable $e) {
        Logger::security('Falha ao auditar backup', ['error' => $e->getMessage()]);
    }
}

function createSqlBackup(PDO $pdo, string $backupDir): string
{
    $fileName = 'nephrocore_backup_' . date('Y-m-d_H-i-s') . '.sql';
    $path = $backupDir . '/' . $fileName;
    $handle = fopen($path, 'w');

    fwrite($handle, "-- Backup NephroCore\n-- Gerado em " . date('Y-m-d H:i:s') . "\n\nSET FOREIGN_KEY_CHECKS=0;\n\n");
    $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);

    foreach ($tables as $table) {
        $create = $pdo->query('SHOW CREATE TABLE `' . str_replace('`', '``', $table) . '`')->fetch(PDO::FETCH_ASSOC);
        fwrite($handle, "DROP TABLE IF EXISTS `{$table}`;\n" . $create['Create Table'] . ";\n\n");

        $rows = $pdo->query('SELECT * FROM `' . str_replace('`', '``', $table) . '`');
        while ($row = $rows->fetch(PDO::FETCH_ASSOC)) {
            $columns = array_map(fn($c) => '`' . str_replace('`', '``', $c) . '`', array_keys($row));
            $values = array_map(fn($v) => $v === null ? 'NULL' : $pdo->quote((string) $v), array_values($row));
            fwrite($handle, 'INSERT INTO `' . $table . '` (' . implode(',', $columns) . ') VALUES (' . implode(',', $values) . ");\n");
        }
        fwrite($handle, "\n");
    }

    fwrite($handle, "SET FOREIGN_KEY_CHECKS=1;\n");
    fclose($handle);
    return $fileName;
}

$message = null;
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!Csrf::validateToken($_POST['csrf_token'] ?? null, 'backup')) {
        $message = ['type' => 'danger', 'text' => 'Sessão expirada. Tente novamente.'];
    } else {
        try {
            $file = createSqlBackup($pdo, $backupDir);
            auditBackup($pdo, 'backup_created', ['file' => $file]);
            $message = ['type' => 'success', 'text' => 'Backup criado com sucesso.'];
        } catch (Throwable $e) {
            Logger::error('Erro ao criar backup', ['error' => $e->getMessage()]);
            $message = ['type' => 'danger', 'text' => 'Não foi possível criar o backup.'];
        }
    }
}

if (isset($_GET['download'])) {
    $file = basename((string) $_GET['download']);
    if (!preg_match('/^nephrocore_backup_\d{4}-\d{2}-\d{2}_\d{2}-\d{2}-\d{2}\.sql$/', $file)) {
        http_response_code(400);
        exit('Arquivo inválido.');
    }
    $path = realpath($backupDir . '/' . $file);
    $realBackupDir = realpath($backupDir);
    if (!$path || !$realBackupDir || strpos($path, $realBackupDir) !== 0 || !is_file($path)) {
        http_response_code(404);
        exit('Arquivo não encontrado.');
    }
    auditBackup($pdo, 'backup_downloaded', ['file' => $file]);
    header('Content-Type: application/sql');
    header('Content-Disposition: attachment; filename="' . $file . '"');
    header('Content-Length: ' . filesize($path));
    readfile($path);
    exit;
}

$backups = glob($backupDir . '/nephrocore_backup_*.sql') ?: [];
rsort($backups);
$pageTitle = 'Backup';
$extraHead = '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">';
$extraScripts = '<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>';
$contentView = $basePath . '/app/Views/pages/admin-backup.php';
require $basePath . '/app/Views/layouts/main.php';