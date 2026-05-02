<?php
/**
 * NephroCore - View da tela de login.
 *
 * Esta view recebe variaveis do AuthController:
 * $error, $oldEmail e $csrfToken.
 */

declare(strict_types=1);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | NephroCore</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            min-height: 100vh;
            background:
                radial-gradient(circle at top left, rgba(15, 118, 110, 0.20), transparent 34rem),
                linear-gradient(135deg, #eef4f1 0%, #ffffff 52%, #e6f0ec 100%);
        }

        .login-card {
            max-width: 440px;
            border: 1px solid #d8e5df;
            border-radius: 24px;
            box-shadow: 0 22px 55px rgba(15, 76, 71, 0.14);
        }

        .brand-mark {
            display: inline-grid;
            width: 54px;
            height: 54px;
            place-items: center;
            border-radius: 18px;
            background: #134e4a;
            color: #ffffff;
            font-weight: 800;
        }

        .btn-nephrocore {
            background: #0f766e;
            border-color: #0f766e;
        }

        .btn-nephrocore:hover {
            background: #134e4a;
            border-color: #134e4a;
        }
    </style>
</head>
<body class="d-flex align-items-center justify-content-center p-3">
    <main class="card login-card w-100 p-4 p-md-5">
        <div class="text-center mb-4">
            <span class="brand-mark mb-3">NC</span>
            <h1 class="h3 mb-1">NephroCore</h1>
            <p class="text-secondary mb-0">Acesse sua conta para continuar</p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger" role="alert">
                <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php endif; ?>

        <form method="post" action="login.php" novalidate>
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">

            <div class="mb-3">
                <label for="email" class="form-label">Email</label>
                <input
                    type="email"
                    class="form-control form-control-lg"
                    id="email"
                    name="email"
                    value="<?= htmlspecialchars($oldEmail, ENT_QUOTES, 'UTF-8'); ?>"
                    autocomplete="email"
                    required
                >
            </div>

            <div class="mb-4">
                <label for="password" class="form-label">Senha</label>
                <input
                    type="password"
                    class="form-control form-control-lg"
                    id="password"
                    name="password"
                    autocomplete="current-password"
                    required
                >
            </div>

            <button type="submit" class="btn btn-nephrocore btn-lg text-white w-100">Entrar</button>
        </form>

        <p class="text-center text-secondary small mt-4 mb-0">
            © 2026 Desenvolvido por Bruno Carvalho
        </p>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
