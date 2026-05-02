<?php
/**
 * NephroCore - P 403.
 *
 * Esta página aparece quando o usuário está logado, mas seu perfil não tem
 * permissão para acessar a área solicitada.
 */

declare(strict_types=1);

if (!function_exists('e')) {
$basePath = is_dir(__DIR__ . '/app') ? __DIR__ : dirname(__DIR__);

require_once $basePath . '/app/Core/helpers.php';
}

http_response_code(403);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Acesso Negado | NephroCore</title>
    <link rel="stylesheet" href="assets/css/app.css">
    <style>
        body {
            display: grid;
            min-height: 100vh;
            margin: 0;
            place-items: center;
        }

        .forbidden-card {
            width: min(92vw, 640px);
            padding: 2.4rem;
            border: 1px solid var(--color-border);
            border-radius: var(--radius-lg);
            background: var(--color-surface);
            box-shadow: var(--shadow-card);
            text-align: center;
        }

        .forbidden-card h1 {
            margin: 0 0 1rem;
            color: var(--color-primary-dark);
            font-size: clamp(2rem, 5vw, 4rem);
        }

        .forbidden-card p {
            color: var(--color-muted);
            font-size: 1.05rem;
            line-height: 1.7;
        }

        .forbidden-card a {
            display: inline-block;
            margin-top: 1rem;
            padding: 0.85rem 1.1rem;
            border-radius: 999px;
            background: var(--color-primary);
            color: #ffffff;
            font-family: Verdana, sans-serif;
            font-size: 0.9rem;
            font-weight: 700;
        }
    </style>
</head>
<body>
    <main class="forbidden-card">
        <span class="eyebrow">Erro 403</span>
        <h1>Acesso negado</h1>
        <p>Acesso negado. Você não tem permissão para acessar esta área.</p>
        <a href="dashboard.php">Voltar para o dashboard</a>
    </main>
</body>
</html>
