<?php
/**
 * NephroCore - Criacao segura do administrador inicial.
 *
 * Este arquivo pode ser executado pelo navegador durante o desenvolvimento local:
 * http://localhost/nephrocore/database/seed_admin.php
 *
 * Tambem pode ser executado pelo terminal:
 * php database/seed_admin.php
 */

declare(strict_types=1);

$basePath = dirname(__DIR__);
$logFile = $basePath . '/logs/database.log';

/**
 * Mostra uma resposta simples, segura e amigavel.
 *
 * A funcao evita repetir HTML e nao exibe detalhes tecnicos do banco.
 */
function showSeedMessage(string $message, bool $success = true): void
{
    $safeMessage = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');

    if (PHP_SAPI === 'cli') {
        echo $message . PHP_EOL;
        return;
    }

    $statusText = $success ? 'Sucesso' : 'Aviso';
    $statusColor = $success ? '#0f766e' : '#b42318';

    echo <<<HTML
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Seed Admin | NephroCore</title>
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
            background: {$statusColor};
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
        <span class="status">{$statusText}</span>
        <h1>{$safeMessage}</h1>
        <p>O seed cria apenas o usuario administrador inicial quando ele ainda nao existe.</p>
    </main>
</body>
</html>
HTML;
}

try {
    /** @var PDO $pdo */
    $pdo = require $basePath . '/app/Core/Database.php';

    $adminEmail = 'admin@nephrocore.local';

    // Prepared statement evita injecao SQL mesmo quando houver dados dinamicos.
    $checkStatement = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
    $checkStatement->execute(['email' => $adminEmail]);

    if ($checkStatement->fetch()) {
        showSeedMessage('Usuario administrador inicial ja existe.', true);
        exit;
    }

    // Nunca salve senha pura no banco. password_hash gera um hash seguro.
    $passwordHash = password_hash('Admin@123', PASSWORD_DEFAULT);

    $insertStatement = $pdo->prepare(
        'INSERT INTO users (name, email, password, role, status, created_at)
         VALUES (:name, :email, :password, :role, :status, NOW())'
    );

    $insertStatement->execute([
        'name' => 'Administrador',
        'email' => $adminEmail,
        'password' => $passwordHash,
        'role' => 'admin',
        'status' => 'ativo',
    ]);

    showSeedMessage('Usuario administrador inicial criado com sucesso.', true);
} catch (Throwable $exception) {
    // Detalhes tecnicos ficam somente no log privado.
    $logMessage = '[' . date('Y-m-d H:i:s') . '] Erro ao executar seed_admin.php: ' . $exception->getMessage() . PHP_EOL;
    error_log($logMessage, 3, $logFile);

    http_response_code(500);
    showSeedMessage('Nao foi possivel criar o usuario administrador inicial.', false);
}