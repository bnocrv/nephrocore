<?php
/**
 * NephroCore - Conexão segura com MySQL usando PDO.
 *
 * Este arquivo não fica público. Ele lê as configurações de /config/database.php
 * e retorna uma instância de PDO para ser usada pela aplicação.
 */

declare(strict_types=1);

require_once __DIR__ . '/Logger.php';

$config = require dirname(__DIR__, 2) . '/config/database.php';

$dsn = sprintf(
    'mysql:host=%s;port=%s;dbname=%s;charset=%s',
    $config['host'],
    $config['port'],
    $config['database'],
    $config['charset']
);

try {
    return new PDO($dsn, $config['username'], $config['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $exception) {
    // Registra o erro técnico em arquivo privado, sem exibir detalhes sensíveis na tela.
    $logMessage = '[' . date('Y-m-d H:i:s') . '] Erro de conexão PDO: ' . $exception->getMessage() . PHP_EOL;
    Logger::database('Erro de conexão PDO', ['error' => $exception->getMessage()]);

    // Lança uma mensagem genérica para quem chamou a conexão tratar com segurança.
    throw new RuntimeException('Não foi possível conectar ao banco de dados no momento.', 0, $exception);
}
