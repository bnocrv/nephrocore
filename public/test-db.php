<?php
/**
 * NephroCore - Teste simples de conexão com o banco.
 *
 * Esta página confirma se a conexão PDO está funcionando.
 * Ela não mostra senha, DSN ou erro técnico na tela.
 */

declare(strict_types=1);

$basePath = is_dir(__DIR__ . '/app') ? __DIR__ : dirname(__DIR__);
$logFile = $basePath . '/logs/database.log';
$message = 'Não foi possível conectar ao banco de dados no momento.';
$isSuccess = false;

try {
    /** @var PDO $pdo */
    $pdo = require $basePath . '/app/Core/Database.php';

    // Consulta simples apenas para validar que o MySQL respondeu.
    $pdo->query('SELECT 1');

    $message = 'Conexão realizada com sucesso';
    $isSuccess = true;
} catch (Throwable $exception) {
    // O erro tecnico vai para o log. A tela mostra apenas mensagem generica.
    $logMessage = '[' . date('Y-m-d H:i:s') . '] Erro em public/test-db.php: ' . $exception->getMessage() . PHP_EOL;
    error_log($logMessage, 3, $logFile);

    http_response_code(500);
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teste de Conexão | NephroCore</title>
    <style>
        body {
            display: grid;
            min-height: 100vh;
            margin: 0;
            place-items: center;
            color: #134e4a;
            font-family: Georgia, 'Times New Roman', serif;
            background: linear-gradient(135deg, #eef4f1, #ffffff);
        }
        main {
            width: min(92vw, 560px);
            padding: 2rem;
            border: 1px solid #d8e5df;
            border-radius: 22px;
            background: #ffffff;
            box-shadow: 0 18px 45px rgba(15, 76, 71, 0.10);
            text-align: center;
        }
        .status {
            display: inline-block;
            margin-bottom: 1rem;
            padding: 0.5rem 0.8rem;
            border-radius: 999px;
            color: #ffffff;
            background: <?= $isSuccess ? '#0f766e' : '#b42318'; ?>;
            font-family: Verdana, sans-serif;
            font-size: 0.85rem;
            font-weight: 700;
        }
        p {
            color: #667085;
            line-height: 1.6;
        }
    </style>
</head>
<body>
    <main>
        <span class="status"><?= $isSuccess ? 'Sucesso' : 'Erro'; ?></span>
        <h1><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></h1>
        <p>Esta página valida apenas a conexão PDO com o banco configurado no NephroCore.</p>
    </main>
</body>
</html>
